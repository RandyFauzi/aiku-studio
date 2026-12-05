<?php

namespace Tests\Feature;

use App\Models\Investor;
use App\Models\PayrollCycle;
use App\Models\Payslip;
use App\Models\ShiftSetting;
use App\Models\StudioRecording;
use App\Models\User;
use App\Services\InvestorProfitService;
use App\Services\PayrollCalculator;
use App\Services\PayrollPeriod;
use App\Services\ShiftPatterns;
use App\Services\StudioTargetService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollCycleTest extends TestCase
{
    use RefreshDatabase;

    private const ORIGINAL = '2026-11-16_2026-12-15';

    private const CLOSED = '2026-11-16_2026-12-12';

    private const NEXT = '2026-12-13_2027-01-15';

    private const PREVIEW = '/api/payroll/close-cycle/preview';

    private const CLOSE = '/api/payroll/close-cycle';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-13 10:00', 'Asia/Makassar'));
        config(['services.kamerakita.owner_email' => 'owner@example.test', 'payroll.hourly_rate' => 50000]);
    }

    private function owner(): User
    {
        return User::factory()->create(['role' => 'admin', 'email' => 'owner@example.test']);
    }

    public function test_close_preserves_history_and_freezes_snapshots_while_payment_and_carry_over_still_work(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);
        $previous = Payslip::create(['employee_name' => 'Ayu', 'period' => '22 Okt 2026 - 15 Nov 2026',
            'status' => 'sudah', 'is_locked' => true, 'total_thp' => 125000]);
        $before = $this->recording('before', '2026-12-12 15:59:59', 60);
        $this->recording('after', '2026-12-12 16:00:00', 30);
        $this->recording('unassigned', '2026-12-10 00:00:00', 12, null);
        $investor = Investor::create(['name' => 'Investor A', 'code' => 'INV-1', 'is_active' => true]);

        ShiftSetting::create(['setting_key' => 'shift_period_'.self::ORIGINAL, 'setting_value' => [
            'revision' => 5, 'config' => ['start_time' => '07:30'],
        ]]);
        ShiftSetting::create(['setting_key' => 'shift_period_2026-12-16_2027-01-15', 'setting_value' => [
            'revision' => 7, 'config' => ['start_time' => '08:30'],
        ]]);

        $this->get('/payslips')->assertOk()->assertSee('Tutup buku periode berjalan');
        $request = ['period_id' => self::ORIGINAL, 'end_date' => '2026-12-12'];
        $preview = $this->getJson(self::PREVIEW.'?'.http_build_query($request))->assertOk()
            ->assertJsonPath('period.id', self::CLOSED)
            ->assertJsonPath('next.id', self::NEXT)
            ->assertJsonPath('total', 50000)
            ->assertJsonPath('moved_recordings', 1)
            ->assertJsonPath('unassigned_recordings', 1)->json();
        $this->assertDatabaseCount('payroll_cycles', 0);

        $submission = $request + ['reason' => 'Tutup lebih awal', 'fingerprint' => $preview['fingerprint']];
        $this->postJson(self::CLOSE, $submission)->assertCreated()
            ->assertJsonPath('closed.closed', true)->assertJsonPath('next.id', self::NEXT);
        $this->postJson(self::CLOSE, $submission)->assertConflict();
        $this->assertDatabaseCount('payroll_cycles', 2);
        $this->assertDatabaseHas('payroll_cycles', ['start_date' => '2026-11-16', 'closed_by' => $owner->id]);
        $this->assertSame(125000, $previous->fresh()->total_thp);
        $this->assertSame('22 Okt 2026 - 15 Nov 2026', $previous->fresh()->period);

        $resolver = app(PayrollPeriod::class);
        $closed = $resolver->resolve(['startDate' => '2026-11-16', 'endDate' => '2026-12-12']);
        $next = $resolver->cutoff(CarbonImmutable::parse('2026-12-16', 'Asia/Makassar'));
        $this->assertSame(self::NEXT, $next['id']);
        $this->assertDatabaseHas('payroll_statuses', ['payroll_cycle_id' => $closed['cycleId'], 'status' => 'belum']);
        $this->assertSame(self::NEXT, app(StudioTargetService::class)->summary()['period']['id']);
        $this->assertSame(self::CLOSED, $resolver->previous($next)['id']);
        $this->assertSame(self::NEXT, $resolver->next($closed)['id']);
        $this->assertSame('2027-01-16_2027-02-15', $resolver->next($next)['id']);
        $this->getJson('/api/payroll/periods')->assertOk()->assertJsonPath('currentPeriod.id', self::NEXT)
            ->assertJsonPath('defaultPeriodId', self::NEXT);
        $patterns = app(ShiftPatterns::class);
        $this->assertSame('07:30', $patterns->read($next)['config']['start_time']);
        $this->assertSame('08:30', $patterns->read($next, CarbonImmutable::parse('2026-12-17', 'Asia/Makassar'))['config']['start_time']);

        $before->update(['billable_min' => 90]);
        $this->recording('new-match', '2026-12-11 00:00:00', 18, 'Budi');
        Investor::create(['name' => 'Investor baru', 'code' => 'INV-2', 'is_active' => true]);
        $this->getJson('/api/payroll/live-summary?periodId='.self::CLOSED)->assertOk()
            ->assertJsonPath('workers.0.thp', 50000)->assertJsonPath('workers.0.is_locked', true)
            ->assertJsonPath('workers.0.status', 'belum')->assertJsonCount(1, 'workers');
        $this->getJson('/api/payroll/live-summary?periodId='.self::NEXT)->assertOk()
            ->assertJsonPath('workers.0.thp', 25000);
        $this->assertSame([$investor->id], array_column(app(InvestorProfitService::class)->summaryForPeriod($closed)['investors'], 'id'));
        $payoutUrl = '/api/investors/'.$investor->id.'/payout';
        $this->postJson($payoutUrl, ['period_id' => self::ORIGINAL, 'status' => 'paid'])->assertConflict();
        $this->postJson($payoutUrl, ['period_id' => self::CLOSED, 'status' => 'paid'])->assertOk()
            ->assertJsonPath('payout.period_id', self::CLOSED);
        $this->assertSame('paid', app(InvestorProfitService::class)->summaryForPeriod($closed, $investor->id)['investors'][0]['payout_status']);
        $this->assertSame(30.0, app(PayrollCalculator::class)->detectPendingCarryOver('Ayu', $next)['total_mins']);
        $this->assertSame(18.0, app(PayrollCalculator::class)->detectPendingCarryOver('Budi', $next)['total_mins']);
        $before->update(['assigned_worker_name' => 'Budi']);
        $this->assertSame(18.0, app(PayrollCalculator::class)->detectPendingCarryOver('Budi', $next)['total_mins']);

        $slip = Payslip::where('payroll_cycle_id', $closed['cycleId'])->sole();
        $this->postJson('/api/payroll/status', ['worker_name' => 'Ayu', 'period' => '16 Nov 2026 - 15 Des 2026',
            'status' => 'sudah', 'expected_thp' => 50000])->assertConflict();
        $this->patchJson('/api/payslips/'.$slip->id.'/status', ['status' => 'sudah'])->assertOk();
        $this->getJson('/api/payroll/live-summary?periodId='.self::CLOSED)->assertOk()
            ->assertJsonPath('stats.totalSudah', 1)->assertJsonPath('stats.totalThp', 50000);
        $this->patchJson('/api/payslips/'.$slip->id.'/status', ['status' => 'belum'])->assertOk();
        $this->assertTrue($slip->fresh()->is_locked);
        $this->deleteJson('/api/payslips/'.$slip->id)->assertConflict();

        $this->travelTo(CarbonImmutable::parse('2026-12-15 10:00', 'Asia/Makassar'));
        $second = ['period_id' => self::NEXT, 'end_date' => '2026-12-14'];
        $secondPreview = $this->getJson(self::PREVIEW.'?'.http_build_query($second))->assertOk()
            ->assertJsonPath('next.id', '2026-12-15_2027-01-15')->json();
        $this->postJson(self::CLOSE, $second + ['reason' => 'Tutup lagi', 'fingerprint' => $secondPreview['fingerprint']])->assertCreated();
        $this->assertDatabaseCount('payroll_cycles', 3);
        $this->assertSame(50000, $slip->fresh()->total_thp);
        $this->assertSame(self::CLOSED, $resolver->cutoff(CarbonImmutable::parse('2026-12-12', 'Asia/Makassar'))['id']);
    }

    public function test_owner_date_preview_and_existing_documents_are_enforced(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $query = ['period_id' => self::ORIGINAL, 'end_date' => '2026-12-12'];
        $this->getJson(self::PREVIEW.'?'.http_build_query($query))->assertForbidden();
        $this->postJson(self::CLOSE, [])->assertForbidden();
        $this->get('/payslips')->assertOk()->assertDontSee('Tutup buku periode berjalan');

        $this->actingAs($this->owner());
        $today = array_replace($query, ['end_date' => '2026-12-13']);
        $this->getJson(self::PREVIEW.'?'.http_build_query($today))->assertUnprocessable();
        $previewUrl = self::PREVIEW.'?'.http_build_query($query);
        $preview = $this->getJson($previewUrl)->assertOk()->json();
        $this->recording('new', '2026-12-12 15:59:59', 45);
        $this->postJson(self::CLOSE, $query + ['reason' => 'Penutupan', 'fingerprint' => $preview['fingerprint']])->assertConflict();

        Payslip::create(['employee_name' => 'Ayu', 'period' => '16 Nov 2026 - 15 Des 2026', 'status' => 'sudah', 'is_locked' => true]);
        $this->getJson($previewUrl)->assertConflict();
        $this->assertDatabaseCount('payroll_cycles', 0);
        $this->assertSame(self::ORIGINAL, app(PayrollPeriod::class)->cutoff()['id']);
    }

    private function recording(string $id, string $utc, int $minutes, ?string $worker = 'Ayu'): StudioRecording
    {
        return StudioRecording::create([
            'record_id' => $id,
            'participant_email' => 'phone@example.test',
            'assigned_worker_name' => $worker,
            'recorded_at' => $utc,
            'billable_min' => $minutes,
            'duration_min' => $minutes,
        ]);
    }
}
