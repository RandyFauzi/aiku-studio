<?php

namespace App\Http\Controllers;

use App\Services\PayrollClosing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PayrollCycleController extends Controller
{
    public function preview(Request $request, PayrollClosing $closing): JsonResponse
    {
        abort_unless(PayrollClosing::canClose($request->user()), 403);
        $fields = $request->validate([
            'period_id' => 'required|string|max:32',
            'end_date' => 'required|date_format:Y-m-d',
        ]);

        return response()->json($closing->preview($fields['period_id'], $fields['end_date']));
    }

    public function store(Request $request, PayrollClosing $closing): JsonResponse
    {
        abort_unless(PayrollClosing::canClose($request->user()), 403);
        $fields = $request->validate([
            'period_id' => 'required|string|max:32',
            'end_date' => 'required|date_format:Y-m-d',
            'reason' => 'required|string|max:500',
            'fingerprint' => 'required|string|size:64',
        ]);

        return response()->json($closing->close(
            $fields['period_id'], $fields['end_date'], $fields['reason'], $fields['fingerprint'], $request->user(),
        ), 201);
    }
}
