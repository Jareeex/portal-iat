<?php

namespace App\Modules\Allowance\Http\Controllers;

use App\Modules\Allowance\Http\Requests\PeriodRequest;
use App\Modules\Allowance\Models\AllowancePeriod;
use App\Modules\Allowance\Support\AllowanceCalculator;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PeriodController extends Controller
{
    public function index(): JsonResponse
    {
        $periods = AllowancePeriod::withCount('items')->withSum('items', 'total')
            ->orderByDesc('start_date')->orderByDesc('id')->get();

        return response()->json($periods);
    }

    /** Buat periode rentang tanggal dan langsung hitung attendance. */
    public function store(PeriodRequest $request, AllowanceCalculator $calculator): JsonResponse
    {
        $dates = $request->validated();
        $startDate = Carbon::createFromFormat('Y-m-d', $dates['start_date']);
        $period = AllowancePeriod::firstOrCreate(
            [
                'start_date' => $dates['start_date'],
                'end_date' => $dates['end_date'],
            ],
            [
                'year' => $startDate->year,
                'month' => $startDate->month,
            ],
        );

        if ($period->isFinal()) {
            return response()->json([
                'message' => 'Periode ini sudah final. Buka kembali dulu kalau perlu dihitung ulang.',
                'period' => $period,
            ]);
        }

        return $this->recalculate($calculator, $period);
    }

    public function show(AllowancePeriod $period): JsonResponse
    {
        $items = $period->items()->with([
            'employee:id,user_id,employee_number',
            'employee.user:id,name,department_id',
            'employee.user.department:id,name',
        ])->get()
            ->sortBy(fn ($i) => $i->employee?->user?->name)->values();

        return response()->json([
            'period' => $period->load('finalizer:id,name'),
            'items' => $items,
        ]);
    }

    public function calculate(AllowanceCalculator $calculator, AllowancePeriod $period): JsonResponse
    {
        abort_if($period->isFinal(), 422, 'Periode sudah final.');

        return $this->recalculate($calculator, $period);
    }

    public function finalize(Request $request, AllowancePeriod $period): JsonResponse
    {
        abort_if($period->isFinal(), 422, 'Periode sudah final.');

        $period->forceFill([
            'status' => AllowancePeriod::FINAL,
            'finalized_by' => $request->user()->getKey(),
            'finalized_at' => now(),
        ])->save();

        return $this->done($period, 'Periode difinalisasi. Angka dikunci dan karyawan bisa melihat slipnya.');
    }

    public function reopen(AllowancePeriod $period): JsonResponse
    {
        $period->forceFill(['status' => AllowancePeriod::DRAFT, 'finalized_by' => null, 'finalized_at' => null])->save();

        return $this->done($period, 'Periode dibuka kembali (draft).');
    }

    public function destroy(AllowancePeriod $period): Response
    {
        abort_if($period->isFinal(), 422, 'Periode final tidak bisa dihapus. Buka kembali dulu.');

        $period->delete();

        return response()->noContent();
    }

    public function export(AllowancePeriod $period): StreamedResponse
    {
        $d = config('allowance.csv_delimiter', ';');
        $items = $period->items()->with([
            'employee:id,user_id,employee_number',
            'employee.user:id,name,department_id',
            'employee.user.department:id,name',
        ])->get()
            ->sortBy(fn ($i) => $i->employee?->user?->name)->values();

        return response()->streamDownload(function () use ($items, $d, $period) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Periode', $period->label], $d);
            fputcsv($out, ['NO', 'No Pegawai', 'Nama', 'Departemen', 'Hari Hadir', 'Tarif Makan', 'Uang Makan',
                'Tarif Transport', 'Uang Transport', 'Total'], $d);

            foreach ($items as $i => $it) {
                fputcsv($out, [$i + 1, $it->employee?->employee_number, $it->employee?->user?->name,
                    $it->employee?->user?->department?->name,
                    $it->attendance_days, $it->meal_rate, $it->meal_total, $it->transport_rate, $it->transport_total, $it->total], $d);
            }

            fputcsv($out, ['', '', '', 'TOTAL', $items->sum('attendance_days'), '', $items->sum('meal_total'),
                '', $items->sum('transport_total'), $items->sum('total')], $d);
            fclose($out);
        }, 'uang-makan-transport-'.$period->start_date->format('Y-m-d').'-'.$period->end_date->format('Y-m-d').'.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function recalculate(AllowanceCalculator $calculator, AllowancePeriod $period): JsonResponse
    {
        $result = $calculator->calculate($period);

        $message = "Dihitung: {$result['employees']} karyawan.";
        if ($result['missing_rate'] > 0) {
            $message .= " PERHATIAN: {$result['missing_rate']} karyawan belum punya tarif master (dihitung Rp 0). Isi tarif dulu lalu hitung ulang.";
        }

        return $this->done($period, $message, 201);
    }

    private function done(AllowancePeriod $period, string $message, int $status = 200): JsonResponse
    {
        return response()->json(['message' => $message, 'period' => $period->fresh()], $status);
    }
}
