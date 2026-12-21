<?php

namespace App\Services;

use App\Models\LoginOtp;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class LoginOtpService
{
    public const TTL_MINUTES = 5;

    public const MAX_ATTEMPTS = 5;

    public const RESEND_SECONDS = 60;

    public const HOURLY_LIMIT_PER_PHONE = 5;

    public const HOURLY_LIMIT_PER_IP = 20;

    public function __construct(public WahaClient $wahaClient) {}

    /**
     * Kirim kode baru lewat session bot. Tidak mengirim apa pun selama masa tunggu masih berjalan.
     *
     * @throws ValidationException
     */
    public function send(string $phone, string $ip): void
    {
        if ($this->resendAvailableIn($phone) > 0) {
            return;
        }

        $limits = [
            "otp-send:phone:{$phone}" => self::HOURLY_LIMIT_PER_PHONE,
            "otp-send:ip:{$ip}" => self::HOURLY_LIMIT_PER_IP,
        ];

        foreach ($limits as $key => $limit) {
            if (RateLimiter::tooManyAttempts($key, $limit)) {
                $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

                throw ValidationException::withMessages([
                    'phone' => "Terlalu banyak permintaan kode. Coba lagi dalam {$minutes} menit.",
                ]);
            }
        }

        // Cache::add bersifat atomik, sehingga klik ganda tidak mengirim dua kode.
        if (! Cache::add($this->cooldownKey($phone), now()->addSeconds(self::RESEND_SECONDS)->getTimestamp(), self::RESEND_SECONDS)) {
            return;
        }

        foreach (array_keys($limits) as $key) {
            RateLimiter::hit($key, 3600);
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $otp = LoginOtp::create([
            'phone' => $phone,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::TTL_MINUTES),
        ]);

        try {
            $sent = $this->wahaClient->sendText(
                config('waha.default_session') ?: 'default',
                "{$phone}@c.us",
                "Kode OTP WAhRapi Anda: {$code}. Berlaku ".self::TTL_MINUTES.' menit. Jangan berikan kode ini kepada siapa pun.',
            )->successful();
        } catch (ConnectionException) {
            $sent = false;
        }

        if (! $sent) {
            $otp->delete();
            Cache::forget($this->cooldownKey($phone));

            throw ValidationException::withMessages([
                'phone' => 'Kode OTP gagal dikirim. Coba lagi beberapa saat.',
            ]);
        }

        LoginOtp::where('phone', $phone)
            ->whereKeyNot($otp->id)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);
    }

    public function verify(string $phone, string $code): bool
    {
        $otp = LoginOtp::where('phone', $phone)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        if (! $otp) {
            return false;
        }

        // Jatah percobaan diambil lebih dulu agar permintaan paralel tidak bisa melewati batas.
        $hasAttemptLeft = LoginOtp::whereKey($otp->id)
            ->where('attempts', '<', self::MAX_ATTEMPTS)
            ->increment('attempts');

        if (! $hasAttemptLeft || ! Hash::check($code, $otp->code_hash)) {
            return false;
        }

        $consumed = LoginOtp::whereKey($otp->id)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        Cache::forget($this->cooldownKey($phone));

        return $consumed === 1;
    }

    public function resendAvailableIn(string $phone): int
    {
        return max(0, (int) Cache::get($this->cooldownKey($phone), 0) - now()->getTimestamp());
    }

    private function cooldownKey(string $phone): string
    {
        return "otp-cooldown:{$phone}";
    }
}
