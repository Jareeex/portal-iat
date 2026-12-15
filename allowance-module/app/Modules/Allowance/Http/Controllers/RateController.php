<?php

namespace App\Modules\Allowance\Http\Controllers;

use App\Modules\Allowance\Http\Requests\RateRequest;
use App\Modules\Allowance\Models\AllowanceRate;
use App\Modules\Hr\Models\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;

/** Master tarif uang makan & transport (per hari hadir). */
class RateController extends Controller
{
    public function index(): JsonResponse
    {
        $rates = AllowanceRate::with([
            'employee:id,user_id,employee_number,name',
            'employee.user:id,name',
        ])
            ->orderByRaw('employee_id is not null')   // default dulu
            ->orderByDesc('effective_from')
            ->get();

        $employees = Employee::query()
            ->with('user:id,name')
            ->orderBy('employee_number')
            ->get(['id', 'user_id', 'employee_number', 'name']);

        return response()->json([
            'rates' => $rates,
            'employees' => $employees,
        ]);
    }

    public function store(RateRequest $request): JsonResponse
    {
        $rate = AllowanceRate::create($request->validated());

        return response()->json($rate, 201);
    }

    public function update(RateRequest $request, AllowanceRate $rate): JsonResponse
    {
        $rate->update($request->validated());

        return response()->json($rate);
    }

    /** Perhitungan yang sudah final tidak terpengaruh karena nilainya sudah di-snapshot. */
    public function destroy(AllowanceRate $rate): Response
    {
        abort_unless(Gate::allows('allowance.manage'), 403);

        $rate->delete();

        return response()->noContent();
    }
}
