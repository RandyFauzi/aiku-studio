<?php

namespace Tests\Feature;

use App\Models\Investor;
use App\Models\InvestorPayout;
use App\Models\PayrollCycle;
use App\Models\PayrollPeriodRule;
use App\Models\PayrollStatus;
use App\Models\Payslip;
use App\Models\User;
use App\Services\PayrollPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollCalendarTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/atur-periode';

    private const OLD = '2026-11-16_2026-12-15';

    private const ARCHIVE = '22 Okt 2026 - 21 Nov 2026';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-05 17:00', 'Asia/Makassar'));
        config(['services.kamerakita.owner_email' => 'owner@example.test']);
    }

    private function owner(): User
    {
        return User::factory()->create(['role' => 'admin', 'email' => 'owner@example.test']);
    }

    private function createRule(string $end = '2026-11-30'): void
    {
        $this->post(self::URL, ['end_date' => $end, 'version' => self::OLD, 'reason' => 'Penutupan lebih awal'])
            ->assertRedirect(self::URL);
    }

    public function test_owner_can_preview_create_edit_and_cancel_without_rewriting_overlapping_archive(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);
        $slip = Payslip::create([
            'employee_name' => 'Ayu', 'period' => self::ARCHIVE, 'status' => 'sudah', 'is_locked' => true,
            'total_thp' => 125000, 'file_path' => '/pdf_slips/original.pdf',
            'evidence_data' => [['date' => '2026-11-21', 'approved_mins' => 150]],
        ]);
        $status = PayrollStatus::create(['worker_name' => 'Ayu', 'period' => self::ARCHIVE, 'status' => 'sudah']);
        $pastSlip = $slip->fresh()->getRawOriginal();
        $pastStatus = $status->fresh()->getRawOriginal();
        $this->get(self::URL.'?end_date=2026-11-30')->assertOk()
            ->assertSee('Atur Periode')->assertSee('16 Nov 2026 - 30 Nov 2026')
            ->assertSee('1 Des 2026 - 15 Jan 2027')->assertSee('1 rentang dokumen tersimpan');
        $this->assertDatabaseEmpty('payroll_period_rules');

        $this->createRule();
        $rule = PayrollPeriodRule::sole();
        $this->assertSame($owner->id, $rule->created_by);
        $this->assertDatabaseEmpty('payroll_cycles');
        $this->assertDatabaseCount('payslips', 1);
        $this->assertSame($pastSlip, $slip->fresh()->getRawOriginal());
        $this->assertSame($pastStatus, $status->fresh()->getRawOriginal());

        $resolver = app(PayrollPeriod::class);
        $now = $resolver->cutoff();
        $this->assertSame('2026-12-01_2027-01-15', $now['id']);
        $this->assertSame('2026-11-16_2026-11-30', $resolver->previous($now)['id']);
        $this->assertSame('2027-01-16_2027-02-15', $resolver->next($now)['id']);
        $this->getJson('/api/payroll/periods')->assertOk()->assertJsonPath('defaultPeriodId', $now['id']);

        // An old paid overlap is retained and prevents a second payment for that worker.
        $this->postJson('/api/payroll/status', ['worker_name' => 'Ayu', 'period' => '16 Nov 2026 - 30 Nov 2026',
            'status' => 'sudah', 'expected_thp' => 1])->assertConflict()->assertJsonFragment([
                'message' => 'Pembayaran bertumpang tindih dengan '.self::ARCHIVE.'. Cocokkan dokumen pembayaran lama terlebih dahulu.',
            ]);
        $this->getJson('/api/payslips/'.$slip->id)->assertOk()->assertJsonPath('period', self::ARCHIVE);

        $editUrl = self::URL.'/'.$rule->id;
        $this->get(self::URL.'?edit='.$rule->id.'&end_date=2026-12-02')->assertOk()->assertSee('Simpan Revisi');
        $edit = ['end_date' => '2026-12-02', 'version' => '1', 'reason' => 'Revisi tanggal'];
        $this->patch($editUrl, $edit)->assertRedirect(self::URL);
        $this->patchJson($editUrl, $edit)->assertConflict();
        $this->assertSame('2026-12-03_2027-01-15', $resolver->cutoff()['id']);
        $this->get(self::URL.'?cancel='.$rule->id)->assertOk()->assertSee('Ya, batalkan penyesuaian');
        $this->delete($editUrl, ['revision' => 2])->assertRedirect(self::URL);
        $this->assertSoftDeleted($rule);
        $this->assertSame(['create', 'edit', 'cancel'], array_column($rule->fresh()->history, 'action'));
        $this->assertSame(self::OLD, $resolver->cutoff()['id']);
        $this->assertSame($pastSlip, $slip->fresh()->getRawOriginal());
        $this->assertSame($pastStatus, $status->fresh()->getRawOriginal());
    }

    public function test_permissions_stale_writes_and_document_guards(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get(self::URL)->assertForbidden();
        $this->postJson(self::URL, [])->assertForbidden();
        $this->actingAs($this->owner());
        $this->postJson(self::URL, ['end_date' => '2026-12-05', 'version' => self::OLD, 'reason' => 'Hari belum selesai'])->assertUnprocessable();
        $this->createRule();
        $rule = PayrollPeriodRule::sole();
        $this->postJson(self::URL, ['end_date' => '2026-12-02', 'version' => self::OLD, 'reason' => 'Tab lama'])->assertConflict();
        $this->postJson('/api/payroll/status', ['worker_name' => 'Budi', 'period' => '16 Nov 2026 - 15 Des 2026',
            'status' => 'sudah', 'expected_thp' => 0])->assertConflict();
        $investor = Investor::create(['name' => 'Investor A', 'code' => 'INV-A', 'is_active' => true]);
        InvestorPayout::create(['investor_id' => $investor->id, 'period_id' => '2026-10-22_2026-11-21',
            'period_name' => self::ARCHIVE, 'total_billable_hours' => 1, 'total_amount_idr' => 5000, 'status' => 'paid']);
        $this->postJson('/api/investors/'.$investor->id.'/payout', ['period_id' => '2026-11-16_2026-11-30',
            'status' => 'paid'])->assertConflict();
        $this->postJson('/api/payroll/status', ['worker_name' => 'Budi', 'period' => '16 Nov 2026 - 30 Nov 2026',
            'status' => 'sudah', 'expected_thp' => 0])->assertOk();
        $this->patchJson(self::URL.'/'.$rule->id, ['end_date' => '2026-12-02', 'version' => '1', 'reason' => 'Revisi'])->assertConflict();
        $this->deleteJson(self::URL.'/'.$rule->id, ['revision' => 1])->assertConflict();
        $this->assertNotSoftDeleted($rule);
    }

    public function test_follow_up_split_keeps_the_first_boundary_and_can_be_cancelled(): void
    {
        $this->actingAs($this->owner());
        $this->createRule();
        $first = PayrollPeriodRule::sole();
        $this->post(self::URL, ['end_date' => '2026-12-03', 'version' => '2026-12-01_2027-01-15',
            'reason' => 'Atur ulang periode berikutnya'])->assertRedirect(self::URL);
        $resolver = app(PayrollPeriod::class);
        $this->assertSame('2026-12-04_2027-01-15', $resolver->cutoff()['id']);
        $this->assertSame('2026-12-01_2026-12-03', $resolver->previous($resolver->cutoff())['id']);
        $this->deleteJson(self::URL.'/'.$first->id, ['revision' => 1])->assertConflict();
        $last = PayrollPeriodRule::latest('id')->firstOrFail();
        $this->delete(self::URL.'/'.$last->id, ['revision' => 1])->assertRedirect(self::URL);
        $this->assertSame('2026-12-01_2027-01-15', $resolver->cutoff()['id']);
    }
}
