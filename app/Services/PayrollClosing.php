<?php

namespace App\Services;

use App\Models\InvestorPayout;
use App\Models\PayrollCycle;
use App\Models\PayrollStatus;
use App\Models\Payslip;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PayrollClosing
{
    public function __construct(
        private PayrollPeriod $periods,
        private PayrollCalculator $calculator,
        private InvestorProfitService $investors,
    ) {}

    public static function canClose(?User $user): bool
    {
        $owner = trim((string) config('services.kamerakita.owner_email'));

        return $owner !== '' && $user?->is_active && $user->role === 'admin'
            && strcasecmp($owner, $user->email) === 0;
    }

    /** Serialize period changes with payslip and payout writes. Call inside a transaction. */
    public static function lockLedger(): void
    {
        $key = 'payroll_cycle_ledger_lock';
        DB::table('shift_settings')->insertOrIgnore(['setting_key' => $key, 'setting_value' => '{}']);
        DB::table('shift_settings')->where('setting_key', $key)->lockForUpdate()->first();
    }

    public function preview(string $expectedPeriod, string $end): array
    {
        return DB::transaction(fn () => $this->plan($expectedPeriod, $end)['preview']);
    }

    public function close(string $expectedPeriod, string $end, string $reason, string $fingerprint, User $owner): array
    {
        return DB::transaction(function () use ($expectedPeriod, $end, $reason, $fingerprint, $owner) {
            self::lockLedger();
            $plan = $this->plan($expectedPeriod, $end);
            abort_unless(hash_equals($plan['preview']['fingerprint'], $fingerprint), 409,
                'Data rekap berubah sejak pratinjau. Buat pratinjau baru sebelum menutup buku.');

            $current = $plan['current'];
            $next = $plan['preview']['next'];
            $closed = $plan['preview']['period'];
            $cycle = PayrollCycle::updateOrCreate(['start_date' => $closed['startDate']], [
                'end_date' => $closed['endDate'],
                'planned_end_date' => $current['endDate'],
                'closed_at' => now(),
                'closed_by' => $owner->id,
                'reason' => $reason,
                'payroll_snapshot' => $plan['summary'],
                'investor_snapshot' => $plan['investors'],
            ]);
            $writer = app(PayslipWriter::class);
            foreach ($plan['slips'] as $worker => $fields) {
                Payslip::create($fields + [
                    'payroll_cycle_id' => $cycle->id,
                    'employee_name' => $worker,
                    'period' => $closed['name'],
                    'active_key' => $writer->key($worker, $closed['name']),
                    'status' => 'belum',
                    'is_locked' => true,
                ]);
                PayrollStatus::create([
                    'payroll_cycle_id' => $cycle->id,
                    'worker_name' => $worker,
                    'period' => $closed['name'],
                    'status' => 'belum',
                ]);
            }
            $newCycle = PayrollCycle::create([
                'start_date' => $next['startDate'],
                'end_date' => $next['endDate'],
                'planned_end_date' => $next['endDate'],
            ]);

            return ['closed' => $this->periods->cycleRange($cycle), 'next' => $this->periods->cycleRange($newCycle)];
        }, 3);
    }

    /** Prevent payment using a stale tab or an overlapping custom report. */
    public function assertFinancialRange(array $period, bool $allowExactCycle = false): void
    {
        $adjusted = app(PayrollCalendar::class)->affects($period);
        if ($adjusted) {
            $canonical = $this->periods->cutoff(CarbonImmutable::parse($period['startDate'], 'Asia/Makassar'));
            abort_unless($canonical['id'] === $period['id'], 409, 'Rentang payroll sudah berubah. Pilih periode aktif atau tinjau dokumen lama di arsip.');
        }
        $overlaps = PayrollCycle::query()
            ->when($adjusted, fn ($query) => $query->whereNotNull('closed_at'))->where('start_date', '<=', $period['endDate'])
            ->where('end_date', '>=', $period['startDate'])->get(['start_date', 'end_date', 'closed_at']);

        foreach ($overlaps as $cycle) {
            $exact = $cycle->start_date === $period['startDate'] && $cycle->end_date === $period['endDate'];
            abort_if(! $exact || ($cycle->closed_at && ! $allowExactCycle), 409,
                'Periode sudah dibagi atau ditutup. Muat ulang dan pilih siklus resmi.');
        }
    }

    private function plan(string $expectedPeriod, string $end): array
    {
        $today = CarbonImmutable::now('Asia/Makassar');
        $current = $this->periods->cutoff($today);
        abort_if(isset($current['calendarRuleId']), 409, 'Gunakan halaman Atur Periode untuk mengubah batas siklus ini.');
        abort_unless($current['id'] === $expectedPeriod && empty($current['closed']), 409,
            'Periode berjalan sudah berubah. Muat ulang halaman.');
        if ($end < $current['startDate'] || $end >= $current['endDate'] || $end >= $today->toDateString()) {
            throw ValidationException::withMessages(['end_date' => 'Pilih tanggal di periode berjalan yang harinya sudah selesai di WITA.']);
        }

        $closed = $this->periods->range($current['startDate'], $end);
        $day = CarbonImmutable::parse($end, 'Asia/Makassar');
        $baseline = $this->periods->defaultCutoff($day);
        $nextBaseline = $this->periods->defaultCutoff(CarbonImmutable::parse($baseline['endDate'], 'Asia/Makassar')->addDay());
        $next = $this->periods->range($day->addDay()->toDateString(), $nextBaseline['endDate']);
        $this->assertNoExistingDocuments($current['startDate'], $next['endDate']);

        $summary = $this->calculator->summary($closed);
        $slips = [];
        foreach ($summary['workers'] as &$worker) {
            $name = $worker['worker_name'];
            $slips[$name] = $this->calculator->calculate($this->calculator->evidence($closed, $name));
            $worker['base_thp'] = $slips[$name]['base_thp'];
            $worker['thp'] = $slips[$name]['total_thp'];
        }
        unset($worker);
        $summary['record_owners'] = [];
        foreach ($slips as $name => $fields) {
            foreach ($fields['evidence_data'] as $day) {
                foreach ($day['tasks'] as $task) {
                    if ((float) $task['approved_mins'] > 0) {
                        $summary['record_owners'][$task['notes']] = (string) $name;
                    }
                }
            }
        }
        $summary['stats']['totalThp'] = array_sum(array_column($slips, 'total_thp'));
        $investors = $this->investors->summaryForPeriod($closed);
        $moved = $this->periods->range($next['startDate'], $current['endDate']);
        $movedCount = $this->calculator->recordings($moved)->count();
        $unassigned = $this->calculator->recordings($closed)->where(function ($query): void {
            $query->whereNull('assigned_worker_name')->orWhereRaw("TRIM(assigned_worker_name) = ''")
                ->orWhereIn('assigned_worker_name', ['???', '?', '-', 'Unknown', 'null', 'undefined']);
        })->count();
        $preview = [
            'period' => $closed,
            'next' => $next,
            'moved_recordings' => $movedCount,
            'unassigned_recordings' => $unassigned,
            'workers' => array_map(fn ($worker) => ['name' => $worker['worker_name'], 'amount' => $worker['thp']], $summary['workers']),
            'total' => $summary['stats']['totalThp'],
            'investor_total' => $investors['totals']['total_investor_profit_idr'],
            'fingerprint' => hash('sha256', serialize([$current['id'], $closed['id'], $slips, $investors, $movedCount, $unassigned])),
        ];

        return compact('current', 'summary', 'slips', 'investors', 'preview');
    }

    private function assertNoExistingDocuments(string $start, string $end): void
    {
        $documents = [
            [Payslip::query()->whereNull('superseded_by_id')->distinct()->pluck('period'), 'period'],
            [PayrollStatus::query()->distinct()->pluck('period'), 'period'],
            [InvestorPayout::query()->distinct()->pluck('period_id'), 'periodId'],
        ];
        foreach ($documents as [$labels, $key]) {
            foreach ($labels as $label) {
                if (blank($label)) {
                    continue;
                }
                try {
                    $period = $this->periods->resolve([$key => $label], lookupCycle: false);
                } catch (ValidationException) {
                    // Historical free-text labels have no date range to remap.
                    continue;
                }
                abort_if($period['startDate'] <= $end && $period['endDate'] >= $start, 409,
                    'Ada slip, status pembayaran, atau bagi hasil pada rentang yang akan dibagi ('.$period['name'].'). Tinjau dokumen tersebut sebelum menutup buku.');
            }
        }
    }
}
