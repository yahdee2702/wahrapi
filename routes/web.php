<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\FileController;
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
        Route::get('/', 'index')->name('index');
        Route::get('/edit', 'edit')->name('edit');
        Route::get('/step-1', 'indexStep1')->name('step1');
        Route::get('/step-2', 'indexStep2')->name('step2');
        Route::get('/step-3', 'indexStep3')->name('step3');

        Route::get('/qrcode/{session:session_name}', 'generateQRCode')->name('qrcode');
        Route::get('/chats/{session:session_name}', 'fetchChats')->name('chats');
    });

Route::controller(FileController::class)
    ->prefix('/file')
    ->name('file.')
    ->middleware(['auth'])
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/unduh-zip', 'downloadZip')->name('zip');
        Route::get('/{attachment}', 'show')->whereNumber('attachment')->name('show');
        Route::get('/{attachment}/unduh', 'download')->whereNumber('attachment')->name('download');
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
