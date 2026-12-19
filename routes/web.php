<?php

use App\Http\Controllers\WAConnectionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/komponen');
});

Route::controller(WAConnectionController::class)
    ->prefix('/koneksi')
    ->name('koneksi.')
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/edit', 'edit')->name('edit');
        Route::get('/step-1', 'indexStep1')->name('step1');
        Route::get('/step-2', 'indexStep2')->name('step2');
        Route::get('/step-3', 'indexStep3')->name('step3');
    });

Route::get('/komponen', function () {
    return view('komponen');
})->name('komponen');
