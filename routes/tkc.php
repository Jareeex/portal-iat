<?php

use App\Http\Controllers\TkcController;
use Illuminate\Support\Facades\Route;

Route::get('/', [TkcController::class, 'biodata'])->name('tkc.biodata');
Route::post('/', [TkcController::class, 'storeBiodata'])->name('tkc.biodata.store');

Route::get('/paket', [TkcController::class, 'choosePackage'])->name('tkc.paket');
Route::post('/paket', [TkcController::class, 'start'])->name('tkc.start');

Route::get('/tes/{token}', [TkcController::class, 'test'])->name('tkc.test');
Route::post('/tes/{token}', [TkcController::class, 'submit'])->name('tkc.submit');

Route::view('/selesai', 'tkc.complete')->name('tkc.complete');
