<?php

use App\Modules\Allowance\Http\Controllers\MyAllowanceController;
use App\Modules\Allowance\Http\Controllers\PeriodController;
use App\Modules\Allowance\Http\Controllers\RateController;
use Illuminate\Support\Facades\Route;

Route::middleware(config('allowance.route.middleware'))
    ->prefix(config('allowance.route.prefix'))
    ->name(config('allowance.route.name'))
    ->group(function () {

        // Karyawan: slip sendiri (periode final)
        Route::get('me', [MyAllowanceController::class, 'index'])->name('me.index');

        // HR / admin (Gate: allowance.manage)
        Route::middleware('can:allowance.manage')->group(function () {
            // Master tarif
            Route::get('rates', [RateController::class, 'index'])->name('rates.index');
            Route::post('rates', [RateController::class, 'store'])->name('rates.store');
            Route::put('rates/{rate}', [RateController::class, 'update'])->name('rates.update');
            Route::delete('rates/{rate}', [RateController::class, 'destroy'])->name('rates.destroy');

            // Perhitungan per periode tanggal
            Route::get('periods', [PeriodController::class, 'index'])->name('periods.index');
            Route::post('periods', [PeriodController::class, 'store'])->name('periods.store');
            Route::get('periods/{period}', [PeriodController::class, 'show'])->name('periods.show');
            Route::post('periods/{period}/calculate', [PeriodController::class, 'calculate'])->name('periods.calculate');
            Route::post('periods/{period}/finalize', [PeriodController::class, 'finalize'])->name('periods.finalize');
            Route::post('periods/{period}/reopen', [PeriodController::class, 'reopen'])->name('periods.reopen');
            Route::get('periods/{period}/export', [PeriodController::class, 'export'])->name('periods.export');
            Route::delete('periods/{period}', [PeriodController::class, 'destroy'])->name('periods.destroy');
        });
    });
