<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('allowance_periods', function (Blueprint $table) {
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
        });

        // Preserve the configured month boundaries for existing periods.
        $startDay = max(1, min(28, (int) config('allowance.period_start_day', 1)));

        DB::table('allowance_periods')->orderBy('id')->get()->each(function ($period) use ($startDay): void {
            $start = Carbon::create((int) $period->year, (int) $period->month, 1)->startOfDay();

            if ($startDay > 1) {
                $start = $start->subMonthNoOverflow()->day($startDay);
            }

            DB::table('allowance_periods')->where('id', $period->id)->update([
                'start_date' => $start->toDateString(),
                'end_date' => $start->copy()->addMonthNoOverflow()->subDay()->toDateString(),
            ]);
        });

        Schema::table('allowance_periods', function (Blueprint $table) {
            $table->dropUnique('allowance_periods_year_month_unique');
            $table->date('start_date')->nullable(false)->change();
            $table->date('end_date')->nullable(false)->change();
            $table->unique(['start_date', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::table('allowance_periods', function (Blueprint $table) {
            $table->dropUnique('allowance_periods_start_date_end_date_unique');
            $table->dropColumn(['start_date', 'end_date']);
            $table->unique(['year', 'month']);
        });
    }
};
