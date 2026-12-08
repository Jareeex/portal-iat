<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'dashboardnew')->name('landing');

Route::fallback(function () {
    abort_if(request()->is('api/*'), 404);

    return response()->file(public_path('index.html'));
});
