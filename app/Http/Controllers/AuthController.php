<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\LoginOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(private LoginOtpService $otpService) {}

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function sendOtp(Request $request): RedirectResponse
    {
        $request->merge(['phone' => $this->normalizePhone($request->string('phone')->toString())]);

        $validated = $request->validate(
            ['phone' => ['required', 'regex:/^628\d{7,11}$/']],
            [
                'phone.required' => 'Masukkan nomor WhatsApp Anda.',
                'phone.regex' => 'Format nomor tidak valid. Contoh: 812 3456 7890.',
            ],
        );

        $this->otpService->send($validated['phone'], $request->ip());

        $request->session()->put('login.phone', $validated['phone']);

        return redirect()->route('login.otp');
    }

    public function showOtp(Request $request): View|RedirectResponse
    {
        $phone = $request->session()->get('login.phone');

        if (! $phone) {
            return redirect()->route('login');
        }

        return view('auth.otp', [
            'maskedPhone' => '+62 '.substr($phone, 2, 3).' •••• '.substr($phone, -4),
            'resendIn' => $this->otpService->resendAvailableIn($phone),
        ]);
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $phone = $request->session()->get('login.phone');

        if (! $phone) {
            return redirect()->route('login');
        }

        $validated = $request->validate(
            ['code' => ['required', 'digits:6']],
            [
                'code.required' => 'Masukkan 6 digit kode OTP.',
                'code.digits' => 'Masukkan 6 digit kode OTP.',
            ],
        );

        if (! $this->otpService->verify($phone, $validated['code'])) {
            return back()->withErrors(['code' => 'Kode salah atau sudah tidak berlaku. Periksa lagi atau minta kode baru.']);
        }

        Auth::login(User::firstOrCreate(['phone' => $phone]), true);

        $request->session()->regenerate();
        $request->session()->forget('login.phone');

        return redirect()->intended(route('koneksi.index'));
    }

    public function resendOtp(Request $request): RedirectResponse
    {
        $phone = $request->session()->get('login.phone');

        if (! $phone) {
            return redirect()->route('login');
        }

        $this->otpService->send($phone, $request->ip());

        return redirect()->route('login.otp');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * Ubah "0812-3456-7890", "812 3456 7890", atau "+62812..." menjadi "62812...".
     */
    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone);

        if ($digits === '') {
            return '';
        }

        $local = ltrim(Str::chopStart($digits, '62'), '0');

        return '62'.$local;
    }
}
