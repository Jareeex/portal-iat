<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'dashboardnew')->name('landing');
Route::view('/fuel-weight-converter', 'fuel-weight-converter')->name('fuel-weight-converter');

Route::prefix('tkc')->group(base_path('routes/tkc.php'));

Route::fallback(function () {
    abort_if(request()->is('api/*'), 404);

    return response()->file(public_path('frontend/index.html'));
});
