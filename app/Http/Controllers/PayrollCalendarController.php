<?php

namespace App\Http\Controllers;

use App\Models\PayrollPeriodRule;
use App\Services\PayrollCalendar;
use App\Services\PayrollClosing;
use App\Services\PayrollPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class PayrollCalendarController extends Controller
{
    public function index(Request $request, PayrollCalendar $calendar, PayrollPeriod $periods): View
    {
        $this->authorizeOwner($request);
        $data = $request->validate([
            'edit' => 'nullable|integer|min:1',
            'cancel' => 'nullable|integer|min:1',
            'end_date' => 'nullable|date_format:Y-m-d',
        ]);
        $edit = isset($data['edit']) ? PayrollPeriodRule::findOrFail($data['edit']) : null;
        $cancel = isset($data['cancel']) ? PayrollPeriodRule::findOrFail($data['cancel']) : null;
        $current = $periods->cutoff();
        $original = $edit
            ? $periods->range($edit->start_date, $edit->original_end_date)
            : $current;
        $maxDate = min(
            CarbonImmutable::now('Asia/Makassar')->subDay()->toDateString(),
            CarbonImmutable::parse($original['endDate'], 'Asia/Makassar')->subDay()->toDateString(),
        );
        $restriction = $edit || $cancel ? $calendar->editRestriction($edit ?? $cancel) : null;
        $plan = null;
        try {
            if (isset($data['end_date']) && $restriction === null && !$cancel) {
                $plan = $calendar->plan($data['end_date'], $edit);
            }
        } catch (HttpExceptionInterface $exception) {
            abort_unless($exception->getStatusCode() === 409, $exception->getStatusCode());
            $restriction = $exception->getMessage();
        }
        $latest = $calendar->latest();
        $latestRestriction = $latest ? $calendar->editRestriction($latest) : null;
        $history = PayrollPeriodRule::withTrashed()->orderByDesc('id')->paginate(10)->fragment('riwayat');

        return view('panel.payroll-periods', compact(
            'current', 'original', 'maxDate', 'edit', 'cancel', 'restriction', 'plan', 'history', 'latest', 'latestRestriction',
        ));
    }

    public function store(Request $request, PayrollCalendar $calendar): RedirectResponse
    {
        $this->authorizeOwner($request);
        $calendar->save($request->user(), $this->validated($request));

        return to_route('payroll.calendar')->with('status', 'Periode diakhiri lebih awal. Periode berikutnya sudah tersedia.');
    }

    public function update(Request $request, PayrollPeriodRule $rule, PayrollCalendar $calendar): RedirectResponse
    {
        $this->authorizeOwner($request);
        $calendar->save($request->user(), $this->validated($request), $rule);

        return to_route('payroll.calendar')->with('status', 'Tanggal akhir periode diperbarui.');
    }

    public function destroy(Request $request, PayrollPeriodRule $rule, PayrollCalendar $calendar): RedirectResponse
    {
        $this->authorizeOwner($request);
        $data = $request->validate(['revision' => 'required|integer|min:1']);
        $calendar->cancel($request->user(), $rule, (int) $data['revision']);

        return to_route('payroll.calendar')->with('status', 'Penyesuaian dibatalkan. Batas sebelumnya berlaku kembali.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'end_date' => 'required|date_format:Y-m-d',
            'version' => 'required|string|max:32',
            'reason' => 'required|string|max:500',
        ]);
    }

    private function authorizeOwner(Request $request): void
    {
        abort_unless(PayrollClosing::canClose($request->user()), 403);
    }
}
