<?php

namespace App\Modules\Allowance\Support;

use App\Modules\Allowance\Models\AllowanceItem;
use App\Modules\Allowance\Models\AllowancePeriod;
use App\Modules\Allowance\Models\AllowanceRate;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Rumus: uang makan = tarif makan x hari hadir, transport = tarif transport x hari hadir.
 * Tarif diambil yang berlaku pada TANGGAL AKHIR periode (khusus karyawan dulu, kalau tidak ada pakai default).
 */
class AllowanceCalculator
{
    /** @return array{employees:int, missing_rate:int} */
    public function calculate(AllowancePeriod $period): array
    {
        [$start, $end] = $period->range();

        $days = $this->attendanceDays($start, $end);

        $rates = AllowanceRate::whereDate('effective_from', '<=', $end->toDateString())
            ->orderByDesc('effective_from')->orderByDesc('id')->get();

        $now = now();
        $rows = [];
        $missing = 0;

        foreach ($days as $employeeId => $count) {
            $rate = $rates->first(fn ($r) => $r->employee_id === (int) $employeeId)
                ?? $rates->first(fn ($r) => $r->employee_id === null);

            if (! $rate) {
                $missing++;
            }

            $meal = (float) ($rate?->meal_rate ?? 0);
            $transport = (float) ($rate?->transport_rate ?? 0);

            $rows[] = [
                'allowance_period_id' => $period->id,
                'employee_id' => (int) $employeeId,
                'attendance_days' => (int) $count,
                'meal_rate' => $meal,
                'transport_rate' => $transport,
                'meal_total' => round($meal * $count, 2),
                'transport_total' => round($transport * $count, 2),
                'total' => round(($meal + $transport) * $count, 2),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::transaction(function () use ($period, $rows) {
            $period->items()->delete();
            foreach (array_chunk($rows, 200) as $chunk) {
                AllowanceItem::insert($chunk);
            }
        });

        return ['employees' => count($rows), 'missing_rate' => $missing];
    }

    /** @return Collection<int,int> [employee_id => jumlah hari hadir] */
    public function attendanceDays(CarbonInterface $start, CarbonInterface $end): Collection
    {
        $c = config('allowance.attendance');
        $g = DB::getQueryGrammar();
        $date = $g->wrap($c['date_column']);

        $rows = DB::table($c['table'])
            ->whereDate($c['date_column'], '>=', $start->toDateString())
            ->whereDate($c['date_column'], '<=', $end->toDateString())
            ->whereNotNull($c['employee_column'])
            ->when($c['status_column'] && $c['present_statuses'],
                fn ($q) => $q->whereIn($c['status_column'], $c['present_statuses']))
            ->selectRaw($g->wrap($c['employee_column'])." as emp, COUNT(DISTINCT DATE({$date})) as days")
            ->groupBy($c['employee_column'])
            ->pluck('days', 'emp');

        if (($c['refers_to'] ?? 'employee') === 'user') {
            $map = (config('allowance.employee_model'))::pluck('id', 'user_id'); // user_id => employee_id
            $out = collect();
            foreach ($rows as $userId => $count) {
                if ($employeeId = $map[$userId] ?? null) {
                    $out[$employeeId] = ($out[$employeeId] ?? 0) + $count;
                }
            }

            return $out;
        }

        return $rows->mapWithKeys(fn ($v, $k) => [(int) $k => (int) $v]);
    }
}
