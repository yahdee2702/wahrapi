<?php

use App\Http\Controllers\WAConnectionController;
use App\Http\Controllers\WahaWebhookController;
use App\Http\Middleware\VerifyWahaWebhookSecret;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/komponen');
});

Route::controller(WAConnectionController::class)
    ->prefix('/koneksi')
    ->name('koneksi.')
    ->middleware(['auth'])
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/edit', 'edit')->name('edit');
        Route::get('/step-1', 'indexStep1')->name('step1');
        Route::get('/step-2', 'indexStep2')->name('step2');
        Route::get('/step-3', 'indexStep3')->name('step3');

        Route::get('/qrcode', 'generateQRCode')->name('qrcode');
    });

Route::get('/komponen', function () {
    return view('komponen');
})->name('komponen');

Route::post('/webhooks/waha/{session:session_name}', [WahaWebhookController::class, 'handle'])->name('webhooks.waha');

if (app()->environment(['local', 'testing'])) {
    Route::prefix('/test')->group(function () {
        Route::get('/login', function (\Illuminate\Http\Request $request) {
            $user = \App\Models\User::where('phone', '6280000000001')->first();
            Auth::login($user, true);
            $request->session()->regenerate();

            return redirect('/');
        });

        Route::get('/logout', function (\Illuminate\Http\Request $request) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/');
        });
    });
}
