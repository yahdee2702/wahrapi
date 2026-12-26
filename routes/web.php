<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\WahaWebhookController;
use App\Http\Controllers\WhatsappConnectionController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('dashboard.index');
})->middleware('auth')->name('dashboard.index');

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
        Route::middleware('verify-whatsapp-session')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/edit/{session:session_name}', 'edit')->name('edit');
            Route::get('/step-1/{session:session_name}', 'indexStep1')->name('step1');
            Route::get('/step-2/{session:session_name}', 'indexStep2')->name('step2');
            Route::get('/step-3/{session:session_name}', 'indexStep3')->name('step3');
        });

        Route::get('/create', 'create')->name('create');
        Route::put('/{session:session_name}', 'update')->name('update');
        Route::delete('/{session:session_name}', 'destroy')->name('delete');

        Route::post('/proceed-step/{session:session_name}/{next_step}', 'proceedToStep')->name('proceedStep');
        Route::post('/retreat-step/{session:session_name}/{previous_step}', 'retreatToStep')->name('retreatStep');
        Route::post('/finish-step/{session:session_name}', 'finishStep')->name('finishStep');
        Route::get('/qrcode/{session:session_name}', 'generateQrCode')->name('qrcode');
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
Route::get('/tugas', [TaskController::class, 'index'])
    ->middleware(['auth'])
    ->name('tugas.index');

Route::get('/pengaturan', [SettingsController::class, 'index'])
    ->middleware(['auth'])
    ->name('pengaturan.index');

Route::get('/komponen', function () {
    return view('komponen');
})->name('komponen');

Route::post('/webhooks/waha/{session:session_name}', [WahaWebhookController::class, 'handle'])->name('webhooks.waha');

if (app()->environment(['local', 'testing'])) {
    Route::prefix('/test')->group(function () {
        Route::get('/login', function (Request $request) {
            $user = User::where('phone', '6280000000001')->first();
            Auth::login($user, true);
            $request->session()->regenerate();

            return redirect('/');
        });

        Route::get('/logout', function (Request $request) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/');
        });
    });
}
