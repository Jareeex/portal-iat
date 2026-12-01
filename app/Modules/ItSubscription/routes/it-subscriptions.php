<?php

use App\Modules\ItSubscription\Http\Controllers\ItSubscriptionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['api', 'auth:sanctum'])
    ->prefix('api/it-subscriptions')
    ->name('it-subscriptions.')
    ->group(function (): void {
        Route::middleware('page.access:it-subscriptions')->group(function (): void {
            Route::get('/', [ItSubscriptionController::class, 'index'])->name('index');
        });

        Route::middleware('page.access:it-subscriptions,edit')->group(function (): void {
            Route::post('/', [ItSubscriptionController::class, 'store'])->name('store');
            Route::put('{subscription}', [ItSubscriptionController::class, 'update'])
                ->whereNumber('subscription')
                ->name('update');
            Route::delete('{subscription}', [ItSubscriptionController::class, 'destroy'])
                ->whereNumber('subscription')
                ->name('destroy');
            Route::post('{subscription}/renew', [ItSubscriptionController::class, 'renew'])
                ->whereNumber('subscription')
                ->name('renew');
        });
    });
