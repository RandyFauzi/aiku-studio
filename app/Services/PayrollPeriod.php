<?php

namespace App\Services;

use App\Models\PayrollCycle;
use App\Models\PayrollPeriodRule;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PayrollPeriod
{
    private const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    public function cutoff(?CarbonImmutable $date = null): array
    {
        $day = ($date ?? CarbonImmutable::now())->setTimezone('Asia/Makassar')->toDateString();
        $cycle = PayrollCycle::query()->select('id', 'start_date', 'end_date', 'closed_at')
            ->where('start_date', '<=', $day)->where('end_date', '>=', $day)
            ->orderByDesc('start_date')->first();

        if ($cycle?->closed_at) {
            return $this->cycleRange($cycle);
        }

        $rule = PayrollPeriodRule::where('start_date', '<=', $day)->where('next_end_date', '>=', $day)
            ->orderByDesc('start_date')->first();
        if ($rule) {
            $ranges = app(PayrollCalendar::class)->ranges($rule);
            return ($day <= $rule->end_date ? $ranges['period'] : $ranges['next']) + [
                'calendarRuleId' => $rule->id,
                'calendarEnded' => $day <= $rule->end_date,
            ];
        }

        return $cycle ? $this->cycleRange($cycle) : $this->defaultCutoff($date);
    }

    public function cycleRange(PayrollCycle $cycle): array
    {
        return $this->range($cycle->start_date, $cycle->end_date) + [
            'cycleId' => $cycle->id,
            'closed' => $cycle->closed_at !== null,
        ];
    }

    private function savedRange(string $start, string $end): array
    {
        $range = $this->range($start, $end);
        $cycle = PayrollCycle::query()->select('id', 'start_date', 'end_date', 'closed_at')
            ->where('start_date', $start)->where('end_date', $end)->first();

        if ($cycle?->closed_at) {
            return $this->cycleRange($cycle);
        }

        $official = $this->cutoff(CarbonImmutable::parse($start, 'Asia/Makassar'));

        return $official['id'] === $range['id'] ? $official : $range;
    }

    /**
     * Menghitung periode cut-off resmi untuk tanggal tertentu (WITA).
     *
     * Aturan Siklus:
     * 1. Siklus Historis (< 22 Okt 2026): Tanggal 22 s/d 21 bulan berikutnya.
     * 2. Siklus Transisi (22 Okt 2026 s/d 15 Nov 2026): 22 Okt 2026 s/d 15 Nov 2026.
     * 3. Siklus Baru (Mulai 16 Nov 2026 dst): Tanggal 16 s/d 15 bulan berikutnya.
     */
    public function defaultCutoff(?CarbonImmutable $date = null): array
    {
        $date = ($date ?? CarbonImmutable::now())->setTimezone('Asia/Makassar');
        $dateStr = $date->toDateString();

        // 1. Periode Transisi: 22 Okt 2026 s/d 15 Nov 2026
        if ($dateStr >= '2026-10-22' && $dateStr <= '2026-11-15') {
            return $this->range('2026-10-22', '2026-11-15');
        }

        // 2. Siklus Baru: Mulai 16 Nov 2026 ke atas (16 s/d 15 bulan berikutnya)
        if ($dateStr >= '2026-11-16') {
            $start = $date->startOfMonth()->day(16);
            if ($date->day < 16) {
                $start = $start->subMonthNoOverflow();
            }

            return $this->range($start->toDateString(), $start->addMonthNoOverflow()->day(15)->toDateString());
        }

        // 3. Siklus Historis: Sebelum 22 Okt 2026 (22 s/d 21 bulan berikutnya)
        $start = $date->startOfMonth()->day(22);
        if ($date->day < 22) {
            $start = $start->subMonthNoOverflow();
        }

        return $this->range($start->toDateString(), $start->addMonthNoOverflow()->day(21)->toDateString());
    }

    /**
     * Mendapatkan periode persis sebelum periode yang diberikan (seamless backward navigation).
     */
    public function previous(array $period): array
    {
        $start = CarbonImmutable::parse($period['startDate'], 'Asia/Makassar');

        return $this->cutoff($start->subDay());
    }

    /**
     * Mendapatkan periode persis setelah periode yang diberikan (seamless forward navigation).
     */
    public function next(array $period): array
    {
        $end = CarbonImmutable::parse($period['endDate'], 'Asia/Makassar');

        return $this->cutoff($end->addDay());
    }

    public function range(string $start, string $end): array
    {
        try {
            $s = CarbonImmutable::createFromFormat('!Y-m-d', $start, 'Asia/Makassar');
            $e = CarbonImmutable::createFromFormat('!Y-m-d', $end, 'Asia/Makassar');
            if ($s->toDateString() !== $start || $e->toDateString() !== $end || $s->gt($e)) {
                throw new \InvalidArgumentException;
            }
        } catch (\Throwable) {
            throw ValidationException::withMessages(['period' => 'Rentang tanggal tidak valid.']);
        }

        return [
            'id' => $start.'_'.$end,
            'name' => $s->day.' '.self::MONTHS[$s->month - 1].' '.$s->year.' - '.$e->day.' '.self::MONTHS[$e->month - 1].' '.$e->year,
            'startDate' => $start,
            'endDate' => $end,
            'startUtc' => $s->utc()->format('Y-m-d H:i:s'),
            'endUtc' => $e->endOfDay()->utc()->format('Y-m-d H:i:s'),
            'isCurrent' => false,
        ];
    }

    public function resolve(array $input, bool $lookupCycle = true): array
    {
        $input = Validator::make($input, [
            'period' => 'sometimes|nullable|string|max:255',
            'periodId' => 'sometimes|nullable|string|max:255',
            'startDate' => 'required_with:endDate|nullable|date_format:Y-m-d',
            'endDate' => 'required_with:startDate|nullable|date_format:Y-m-d',
        ])->validate();
        $range = $lookupCycle ? $this->savedRange(...) : $this->range(...);
        $name = $input['period'] ?? '';
        $id = $input['periodId'] ?? '';
        if (! empty($input['startDate']) && ! empty($input['endDate'])) {
            return $range($input['startDate'], $input['endDate']);
        }
        if ($id === 'training_2026' || str_contains(strtolower($name), 'training')) {
            return array_replace($this->range('2026-09-18', '2026-09-20'), [
                'id' => 'training_2026', 'name' => 'Training (18 Sep 2026 - 20 Sep 2026)', 'isTraining' => true,
            ]);
        }
        if (preg_match('/^(\d{4}-\d{2}-\d{2})_(\d{4}-\d{2}-\d{2})$/', $id, $m)) {
            return $range($m[1], $m[2]);
        }
        if (preg_match('/(\d{1,2})\s+([A-Za-z]+)(?:\s+(\d{4}))?\s*[-–]\s*(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})/', $name, $m)) {
            $months = ['jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'mei' => 5, 'may' => 5, 'jun' => 6, 'jul' => 7, 'agu' => 8, 'aug' => 8, 'sep' => 9, 'okt' => 10, 'oct' => 10, 'nov' => 11, 'des' => 12, 'dec' => 12];
            $sm = $months[strtolower(substr($m[2], 0, 3))] ?? null;
            $em = $months[strtolower(substr($m[5], 0, 3))] ?? null;
            if ($sm && $em) {
                $sy = ($m[3] ?? '') !== '' ? (int) $m[3] : (int) $m[6] - ($sm > $em ? 1 : 0);

                return $range(sprintf('%04d-%02d-%02d', $sy, $sm, $m[1]), sprintf('%04d-%02d-%02d', $m[6], $em, $m[4]));
            }
        }
        if ($id !== '' || $name !== '') {
            throw ValidationException::withMessages(['period' => 'Periode tidak dikenali.']);
        }

        return $this->previous($this->cutoff());
    }
}
