<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\WhatsappConnectionController;
use App\Http\Controllers\WahaWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/komponen');
});

Route::controller(AuthController::class)->group(function () {
    Route::middleware('guest')->prefix('/login')->group(function () {
        Route::get('/', 'showLogin')->name('login');
        Route::post('/', 'sendOtp')->name('login.send');
        Route::get('/otp', 'showOtp')->name('login.otp');
        Route::post('/otp', 'verifyOtp')->name('login.verify');
        Route::post('/otp/resend', 'resendOtp')->name('login.resend');
    });

    Route::post('/logout', 'logout')->middleware('auth')->name('logout');
});

Route::controller(WhatsappConnectionController::class)
    ->prefix('/koneksi')
    ->name('koneksi.')
    ->middleware(['auth'])
    ->group(function () {
        Route::middleware('verify-whatsapp-session')->group(function() {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::get('/edit/{session:session_name}', 'edit')->name('edit');
            Route::get('/step-1/{session:session_name}', 'indexStep1')->name('step1');
            Route::get('/step-2/{session:session_name}', 'indexStep2')->name('step2');
            Route::get('/step-3/{session:session_name}', 'indexStep3')->name('step3');
        });

        Route::post('/proceed-step/{session:session_name}/{next_step}')->name('proceedStep');
        Route::get('/qrcode/{session:session_name}', 'generateQrCode')->name('qrcode');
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
