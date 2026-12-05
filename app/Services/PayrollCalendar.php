<?php

namespace App\Services;

use App\Models\InvestorPayout;
use App\Models\PayrollCycle;
use App\Models\PayrollPeriodRule;
use App\Models\PayrollStatus;
use App\Models\Payslip;
use App\Models\ShiftSetting;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PayrollCalendar
{
    public function __construct(private PayrollPeriod $periods) {}

    public function latest(): ?PayrollPeriodRule
    {
        return PayrollPeriodRule::orderByDesc('start_date')->first();
    }

    public function ranges(PayrollPeriodRule $rule): array
    {
        return [
            'period' => $this->periods->range($rule->start_date, $rule->end_date),
            'next' => $this->periods->range($this->day($rule->end_date)->addDay()->toDateString(), $rule->next_end_date),
        ];
    }

    public function plan(string $endDate, ?PayrollPeriodRule $rule = null): array
    {
        if ($rule) {
            $this->assertEditable($rule);
        }

        $original = $rule
            ? $this->periods->range($rule->start_date, $rule->original_end_date)
            : $this->periods->cutoff();
        $this->periods->range($endDate, $endDate);
        if ($endDate < $original['startDate'] || $endDate >= $original['endDate']
            || $endDate >= CarbonImmutable::now('Asia/Makassar')->toDateString()) {
            throw ValidationException::withMessages(['end_date' => 'Pilih tanggal dalam siklus ini, sebelum akhir semula dan sebelum hari ini (WITA).']);
        }

        $normalEnd = $this->periods->defaultCutoff($this->day($endDate))['endDate'];
        $nextEnd = max($original['endDate'], $this->periods->defaultCutoff($this->day($normalEnd)->addDay())['endDate']);
        $period = $this->periods->range($original['startDate'], $endDate);
        $next = $this->periods->range($this->day($endDate)->addDay()->toDateString(), $nextEnd);
        $this->assertNoFinalCycle($period['startDate'], $next['endDate']);
        $documents = $this->documentRanges();
        $overlaps = count(array_filter($documents, fn ($doc) => $doc['startDate'] <= $next['endDate'] && $doc['endDate'] >= $period['startDate']));

        return [
            'original' => $original,
            'period' => $period,
            'next' => $next,
            'overlaps' => $overlaps,
            'version' => $rule ? (string) $rule->revision : $original['id'],
        ];
    }

    public function save(User $actor, array $data, ?PayrollPeriodRule $rule = null): void
    {
        DB::transaction(function () use ($actor, $data, $rule): void {
            PayrollClosing::lockLedger();
            if ($rule) {
                $rule = PayrollPeriodRule::findOrFail($rule->id);
            }
            $plan = $this->plan($data['end_date'], $rule);
            abort_unless($plan['version'] === $data['version'], 409, 'Pengaturan sudah berubah. Lihat pratinjau lagi.');
            $values = [
                'start_date' => $plan['period']['startDate'],
                'original_end_date' => $plan['original']['endDate'],
                'end_date' => $plan['period']['endDate'],
                'next_end_date' => $plan['next']['endDate'],
                'reason' => $data['reason'],
            ];
            $entry = $values + $this->audit($actor, $rule ? 'edit' : 'create');
            if (! $rule) {
                PayrollPeriodRule::create($values + ['created_by' => $actor->id, 'history' => [$entry]]);
                return;
            }

            $rule->update($values + [
                'revision' => $rule->revision + 1,
                'history' => [...$rule->history, $entry],
            ]);
        }, 3);
    }

    public function cancel(User $actor, PayrollPeriodRule $rule, int $revision): void
    {
        DB::transaction(function () use ($actor, $rule, $revision): void {
            PayrollClosing::lockLedger();
            $rule = PayrollPeriodRule::findOrFail($rule->id);
            abort_unless($rule->revision === $revision, 409, 'Pengaturan sudah berubah. Muat ulang halaman.');
            $this->assertEditable($rule);
            $rule->update([
                'revision' => $rule->revision + 1,
                'history' => [...$rule->history, $this->audit($actor, 'cancel')],
            ]);
            $rule->delete();
        }, 3);
    }

    public function editRestriction(PayrollPeriodRule $rule): ?string
    {
        if ($rule->id !== $this->latest()?->id || $rule->next_end_date < CarbonImmutable::now('Asia/Makassar')->toDateString()) {
            return 'Hanya penyesuaian terakhir yang masih berlaku yang bisa direvisi.';
        }

        $ranges = $this->ranges($rule);
        $ids = [$ranges['period']['id'], $ranges['next']['id']];
        if (ShiftSetting::whereIn('setting_key', array_map(fn ($id) => 'shift_period_'.$id, $ids))->exists()) {
            return 'Pola shift sudah disimpan untuk rentang hasil pengaturan ini.';
        }
        foreach ($this->documentRanges() as $document) {
            if (in_array($document['id'], $ids, true)) {
                return 'Ada dokumen yang sudah memakai hasil pengaturan ini. Periksalah dokumen tersebut sebelum mengoreksi batas.';
            }
        }

        return null;
    }

    /** True when finance is acting on a range affected by a calendar rule. */
    public function affects(array $period): bool
    {
        return PayrollPeriodRule::where('start_date', '<=', $period['endDate'])
            ->where('next_end_date', '>=', $period['startDate'])->exists();
    }

    public function assertNoDuplicatePayment(array $period, ?string $worker = null, ?int $investorId = null): void
    {
        if (! $this->affects($period)) {
            return;
        }

        if ($worker !== null) {
            $normalized = mb_strtolower(trim($worker));
            $slips = Payslip::whereNull('superseded_by_id')->whereRaw('LOWER(TRIM(employee_name)) = ?', [$normalized])
                ->where(fn ($query) => $query->where('status', 'sudah')->orWhere('is_locked', true))->pluck('period');
            $statuses = PayrollStatus::whereRaw('LOWER(TRIM(worker_name)) = ?', [$normalized])
                ->where('status', 'sudah')->pluck('period');
            $labels = $slips->merge($statuses)->unique();
        } else {
            $labels = InvestorPayout::where('investor_id', $investorId)->where('status', 'paid')->pluck('period_id')->unique();
        }

        foreach ($labels as $label) {
            $other = $this->parse($label, $worker !== null ? 'period' : 'periodId');
            if ($other && $other['id'] !== $period['id'] && $other['startDate'] <= $period['endDate'] && $other['endDate'] >= $period['startDate']) {
                abort(409, 'Pembayaran bertumpang tindih dengan '.$other['name'].'. Cocokkan dokumen pembayaran lama terlebih dahulu.');
            }
        }
    }

    private function assertEditable(PayrollPeriodRule $rule): void
    {
        $restriction = $this->editRestriction($rule);
        abort_if($restriction !== null, 409, $restriction ?? '');
        $this->assertNoFinalCycle($rule->start_date, $rule->next_end_date);
    }

    private function assertNoFinalCycle(string $start, string $end): void
    {
        abort_if(PayrollCycle::whereNotNull('closed_at')->where('start_date', '<=', $end)
            ->where('end_date', '>=', $start)->exists(), 409, 'Rentang ini menyentuh siklus dengan nominal yang sudah dikunci.');
    }

    private function documentRanges(): array
    {
        $ranges = [];
        foreach ([
            [Payslip::whereNull('superseded_by_id')->distinct()->pluck('period'), 'period'],
            [PayrollStatus::query()->distinct()->pluck('period'), 'period'],
            [InvestorPayout::query()->distinct()->pluck('period_id'), 'periodId'],
        ] as [$labels, $field]) {
            foreach ($labels as $label) {
                if ($range = $this->parse($label, $field)) {
                    $ranges[$range['id']] = $range;
                }
            }
        }

        return $ranges;
    }

    private function parse(?string $label, string $field): ?array
    {
        if (blank($label)) {
            return null;
        }

        try {
            return $this->periods->resolve([$field => $label], lookupCycle: false);
        } catch (ValidationException) {
            return null;
        }
    }

    private function day(string $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date, 'Asia/Makassar');
    }

    private function audit(User $actor, string $action): array
    {
        return ['action' => $action, 'user_id' => $actor->id, 'at' => now()->toIso8601String()];
    }
}
