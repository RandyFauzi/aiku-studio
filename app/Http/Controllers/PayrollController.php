<?php

namespace App\Http\Controllers;

use App\Models\PayrollStatus;
use App\Models\Payslip;
use App\Models\StudioRecording;
use App\Services\InvestorProfitService;
use App\Services\PayrollCalculator;
use App\Services\PayrollClosing;
use App\Services\PayrollPeriod;
use App\Services\PayslipWriter;
use App\Services\PayrollPaymentStatus;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PayrollController extends Controller
{
    public function verifyProfitPin(Request $request)
    {
        $data = $request->validate([
            'pin' => 'required|string|max:20',
        ]);

        $expected = (string) config('payroll.profit_pin', '123123');
        if (! hash_equals($expected, trim($data['pin']))) {
            return response()->json([
                'success' => false,
                'message' => 'PIN salah. Silakan coba lagi.',
            ], 422);
        }

        return response()->json(['success' => true]);
    }

    public function periods(PayrollPeriod $resolver)
    {
        $current = $resolver->cutoff();
        $current['isCurrent'] = true;
        $current['latestCloseDate'] = min(
            CarbonImmutable::now('Asia/Makassar')->subDay()->toDateString(),
            CarbonImmutable::parse($current['endDate'], 'Asia/Makassar')->subDay()->toDateString(),
        );
        $periods = [$current];
        $cursor = $current;
        for ($i = 1; $i <= 5; $i++) {
            $cursor = $resolver->previous($cursor);
            $periods[] = $cursor;
        }
        $periods[] = $resolver->resolve(['periodId' => 'training_2026']);
        $resolveDefault = function () use ($periods, $current) {
            foreach ($periods as $period) {
                if (empty($period['isTraining']) && StudioRecording::whereBetween('recorded_at', [$period['startUtc'], $period['endUtc']])->exists()) {
                    return $period['id'];
                }
            }

            return $current['id'];
        };

        $default = isset($current['cycleId']) || isset($current['calendarRuleId'])
            ? $current['id']
            : (app()->runningUnitTests()
                ? $resolveDefault()
                : Cache::remember('payroll:default_period:'.$current['id'], 120, $resolveDefault));

        return response()->json(['periods' => $periods, 'currentPeriod' => $current, 'defaultPeriodId' => $default]);
    }

    public function summary(Request $request, PayrollPeriod $resolver, PayrollCalculator $calculator, InvestorProfitService $investorProfit)
    {
        $period = $resolver->resolve($request->query());
        $data = $calculator->summary($period);
        $data['investor_share'] = $investorProfit->totalShareForPeriod($period);

        return response()->json($data);
    }

    public function evidence(Request $request, PayrollPeriod $resolver, PayrollCalculator $calculator)
    {
        $request->validate(['worker' => 'required|string|max:255']);
        $period = $resolver->resolve($request->query());
        $slip = app(PayslipWriter::class)->unique($request->worker, $period['name']);
        if (! empty($period['closed'])) {
            abort_unless((int) $slip?->payroll_cycle_id === (int) $period['cycleId'], 404, 'Pekerja tidak memiliki slip saat buku ditutup.');
        }
        $statusRecord = \App\Models\PayrollStatus::where('worker_name', trim($request->worker))->where('period', $period['name'])->first();
        $effectiveStatus = $statusRecord?->status ?? $slip?->status ?? 'belum';
        $isLocked = (bool) ($slip && ($slip->payroll_cycle_id || (($slip->is_locked || $slip->status === 'sudah') && $effectiveStatus === 'sudah')));
        $forceRefresh = $request->boolean('refresh');
        $useLive = ! $isLocked && ($forceRefresh || ! $slip); // Existing documents stay snapshots until explicit refresh.

        return response()->json([
            'existingSlipId' => $slip?->id,
            'employee_name' => $request->worker,
            'period' => $period['name'],
            'total_thp' => $slip?->total_thp,
            'bonus' => $slip?->bonus ?? 0,
            'pending_carry_over_amount' => $slip?->pending_carry_over_amount ?? 0,
            'pending_carry_over_hours' => $slip?->pending_carry_over_hours ?? 0,
            'pending_carry_over_data' => $slip?->pending_carry_over_data,
            'is_locked' => $isLocked,
            'evidence' => $useLive ? $calculator->evidence($period, $request->worker) : $slip->evidence_data,
        ]);
    }

    public function pendingCarryOver(Request $request, PayrollCalculator $calculator)
    {
        $request->validate([
            'worker' => 'required|string|max:255',
            'period' => 'required|string|max:255',
            'exclude_slip_id' => 'nullable|integer',
        ]);

        return response()->json($calculator->detectPendingCarryOver(
            $request->input('worker'),
            $request->input('period'),
            $request->filled('exclude_slip_id') ? (int) $request->input('exclude_slip_id') : null
        ));
    }

    public function status(Request $request)
    {
        $fields = $request->validate(['worker_name' => 'required|string|max:255', 'period' => 'required|string|max:255',
            'status' => 'required|in:belum,sudah', 'notes' => 'nullable|string|max:10000',
            'expected_thp' => 'required_if:status,sudah|nullable|integer|min:0']);
        DB::transaction(function () use ($fields) {
            app(PayrollPaymentStatus::class)->set($fields['worker_name'], $fields['period'], $fields['status'], $fields['notes'] ?? null, true, $fields['expected_thp'] ?? null);
        }, 3);

        return response()->json(['success' => true] + $fields);
    }
}
