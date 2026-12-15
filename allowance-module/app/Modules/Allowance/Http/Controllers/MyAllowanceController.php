<?php

namespace App\Modules\Allowance\Http\Controllers;

use App\Modules\Allowance\Models\AllowanceItem;
use App\Modules\Allowance\Models\AllowancePeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/** Karyawan melihat uang makan & transport miliknya (hanya periode yang sudah final). */
class MyAllowanceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $employee = (config('allowance.employee_model'))::where('user_id', $request->user()->getKey())->first();

        $items = $employee
            ? AllowanceItem::with('period')
                ->where('employee_id', $employee->id)
                ->whereHas('period', fn ($q) => $q->where('status', AllowancePeriod::FINAL))
                ->get()
                ->sortByDesc(fn ($i) => $i->period->start_date->toDateString())
                ->values()
            : collect();

        return response()->json($items);
    }
}
