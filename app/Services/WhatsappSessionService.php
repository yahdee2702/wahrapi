<?php

namespace App\Services;

use App\Models\Chat;
use App\Models\User;
use App\Models\WhatsappSession;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Service untuk mengelola siklus hidup, validasi step, QR code, dan sinkronisasi chat sesi WhatsApp.
 */
class WhatsappSessionService
{
    /**
     * Inisialisasi service dengan WahaClient.
     *
     * @param  WahaClient  $wahaClient  Client HTTP untuk berkomunikasi dengan WAHA API.
     */
    public function __construct(private WahaClient $wahaClient) {}

    /**
     * Membuat sesi WhatsApp baru di database dan mendaftarkannya ke WAHA.
     *
     * @param  User  $user  Pengguna pemilik sesi.
     *
     * @throws \Exception Jika gagal membuat sesi di WAHA.
     */
    public function createNewSesssion(User $user): ?WhatsappSession
    {
        $initials = $user->name ? Str::initials($user->name, true) : substr(uniqid(), -4);
        $sessionName = $initials.'-'.uniqid();
        $secretHash = Str::random(64);
        $session = WhatsappSession::create([
            'user_id' => Auth::id(),
            'session_name' => $sessionName,
            'display_name' => ucfirst($sessionName),
            'secret_hash' => $secretHash,
        ]);

        try {
            $wahaRes = $this->createWahaSession($sessionName, $secretHash);

            if ($wahaRes->failed()) {
                $session->delete();
                $error = $wahaRes->json('message') ?: $wahaRes->json('error') ?: 'Gagal membuat session WhatsApp. Silakan coba lagi.';
                if (is_array($error)) {
                    $error = implode(', ', $error);
                }
                throw new \Exception((string) $error);
            }
        } catch (\Exception $e) {
            $session->delete();
            throw $e;
        }

        return $session;
    }

    /**
     * Mendaftarkan sesi ke WAHA beserta konfigurasi webhook.
     *
     * @param  string  $sessionName  Nama sesi yang didaftarkan
     * @param  string  $secretHash  Hash untuk header webhook; divalidasi ketika pesan dari webhook masuk
     */
    public function createWahaSession(string $sessionName, string $secretHash): Response
    {
        $webhookUrl = rtrim(config('waha.webhook_base'), '/')
            .route('webhooks.waha', ['session' => $sessionName], false);

        return $this->wahaClient->createSession($sessionName, [
            'noweb' => [
                'store' => [
                    'enabled' => true,
                    'fullSync' => false, // ubah ke true jika butuh sinkronisasi riwayat pesan lama juga
                ],
            ],
            'ignore' => [
                'groups' => false,
                'status' => true,
                'channels' => true,
            ],
            'webhooks' => [
                [
                    'url' => $webhookUrl,
                    'events' => [
                        'session.status',
                        'message',
                        'message.revoked',
                        'message.edited',
                        'group.v2.update',
                    ],
                    'customHeaders' => [
                        [
                            'name' => 'X-Webhook-Secret',
                            'value' => $secretHash,
                        ],
                    ],
                ],
            ],
        ]);
    }

    /**
     * Mengambil status terbaru sesi dari WAHA dan menyelaraskan state lokalnya.
     *
     * @param  WhatsappSession  $session  Model sesi WhatsApp.
     *
     * @throws HttpException Jika gagal mendapatkan informasi sesi dari WAHA.
     */
    public function prepareSession(WhatsappSession $session): void
    {
        $wahaRes = $this->wahaClient->getSession($session->session_name);
        if ($wahaRes->failed()) {
            $error = $wahaRes->json('message') ?? 'Gagal mendapatkan session WhatsApp. Silakan coba lagi.';
            throw new HttpException($wahaRes->status() ?: 502, $error);
        }

        $status = $wahaRes->json('status');

        $this->restartSessionFromStatus($session, $status);
    }

    /**
     * Menangani transisi status atau memulai ulang sesi berdasarkan status dari WAHA.
     *
     * @param  WhatsappSession  $session  Model sesi WhatsApp.
     * @param  string  $status  Status sesi dari WAHA (misal: working, scan_qr_code, stopped, failed).
     */
    public function restartSessionFromStatus(WhatsappSession $session, string $status): void
    {
        if ($status == 'working') {
            $session->connect();

            return;
        }

        if ($status == 'scan_qr_code' && $session->connected_at) {
            $session->disconnect();
        }

        if (in_array($status, ['stopped', 'failed'])) {
            if ($status == 'failed') {
                $this->wahaClient->stopSession($session->session_name);

                $session->disconnect();
            }

            $this->wahaClient->startSession($session->session_name);
        }
    }

    /**
     * Memvalidasi lalu memindahkan sesi ke langkah (step) berikutnya.
     *
     * @param  WhatsappSession  $session  Model sesi WhatsApp.
     * @param  int  $nextStep  Nomor langkah tujuan.
     *
     * @throws \Exception Jika syarat perpindahan step tidak terpenuhi.
     */
    public function proceedToStep(WhatsappSession $session, int $nextStep): void
    {
        $this->canProceedToStep($session, $nextStep);
        $session->current_step = $nextStep;
        $session->save();
    }

    /**
     * Memeriksa apakah sesi memenuhi syarat untuk berpindah ke langkah tertentu.
     *
     * @param  WhatsappSession  $session  Model sesi WhatsApp.
     * @param  int  $nextStep  Nomor langkah tujuan.
     *
     * @throws \Exception Jika validasi langkah gagal atau step tidak valid.
     */
    public function canProceedToStep(WhatsappSession $session, int $nextStep): void
    {
        $currentStep = $session->current_step;
        if ($currentStep == 1 && $nextStep == 2) {
            // Verifikasi step 1 - Cek jika sudah konek

            if (! $session->connected_at || $session->waha_status != 'working') {
                $this->restartSessionFromStatus($session, $session->waha_status);
                throw new \Exception('Tidak dapat melanjutkan ke step 2');
            }

            return;
        } elseif ($currentStep == 2 && $nextStep == 3) {
            // Verifikasi step 2 - Cek sudah ada 1 percakapan yang ditracking
            $tracked_chats = Chat::where('whatsapp_session_id', $session->id)
                ->tracked()
                ->exists();

            if (! $tracked_chats) {
                throw new \Exception('Tidak dapat melanjutkan ke step 3');
            }

            return;
        } elseif ($nextStep == 4) {
            // Verifikasi step 3 - Cek jika step sebelumnya sudah dilakukan
            if ($currentStep != 3) {
                throw new \Exception('Tidak dapat menyelesaikan step jika step sebelumnya belum selesai');
            } else {
                return;
            }
        }

        throw new \Exception("Step tidak valid: {$currentStep} {$nextStep}");
    }

    /**
     * Memvalidasi lalu memindahkan sesi ke langkah (step) sebelumnya.
     *
     * @param  WhatsappSession  $session  Model sesi WhatsApp.
     * @param  int  $previousStep  Nomor langkah tujuan.
     *
     * @throws \Exception Jika syarat perpindahan step tidak terpenuhi.
     */
    public function retreatToStep(WhatsappSession $session, int $previousStep): void
    {
        $this->canRetreatToStep($session, $previousStep);
        $session->current_step = $previousStep;
        $session->save();
    }

    /**
     * Memeriksa apakah sesi memenuhi syarat untuk kembali ke langkah sebelumnya.
     *
     * @param  WhatsappSession  $session  Model sesi WhatsApp.
     * @param  int  $previousStep  Nomor langkah tujuan.
     *
     * @throws \Exception Jika validasi langkah gagal atau step tidak valid.
     */
    public function canRetreatToStep(WhatsappSession $session, int $previousStep): void
    {
        $current_step = $session->current_step;
        if ($current_step == 2 && $previousStep == 1) {
            try {
                $this->wahaClient->logoutSession($session->session_name);
                $session->current_step = 1;
                $session->save();
            } catch (\Exception $_) {
                throw new \Exception('Tidak dapat mundur ke step 1');
            }

            return;
        } elseif ($current_step == 3 && $previousStep == 2) {
            return;
        }

        throw new \Exception('Step tidak valid');
    }

    /**
     * Menentukan nama route tujuan redirect berdasarkan ketersediaan dan kelengkapan sesi pengguna.
     *
     * @param  User  $user  Pengguna yang sedang aktif.
     * @param  WhatsappSession|null  $session  Sesi spesifik yang sedang diakses (opsional).
     * @param  int|null  $expectedStep  Nomor step yang diharapkan pada halaman saat ini.
     * @return string|null Nama route redirect, atau null jika tidak perlu redirect.
     */
    public function redirectRoute(User $user, ?WhatsappSession $session = null, ?int $expectedStep = null): ?string
    {
        if ($session) {
            return $this->redirectRouteByStep($session, $expectedStep);
        }

        $sessions = WhatsappSession::where('user_id', $user->id)->exists();

        if ($sessions) {
            return null;
        }

        return 'koneksi.create';
    }

    /**
     * Menentukan nama route redirect berdasarkan step sesi saat ini dan step yang diharapkan.
     *
     * @param  WhatsappSession  $session  Model sesi WhatsApp.
     * @param  int  $expectedStep  Nomor step yang diharapkan pada halaman saat ini.
     * @return string|null Nama route redirect, atau null jika tidak perlu redirect.
     */
    public function redirectRouteByStep(WhatsappSession $session, int $expectedStep): ?string
    {
        $currentStep = (int) $session->current_step;
        $isConnected = $session->status === 'connected' && ! empty($session->connected_at);

        if (! $isConnected) {
            return $expectedStep === 1 ? null : 'koneksi.step1';
        }

        if ($currentStep === 4 && empty($session->completed_at)) {
            return $expectedStep === 3 ? null : 'koneksi.step3';
        }

        if ($currentStep === $expectedStep) {
            return null;
        }

        return 'koneksi.step'.$currentStep;
    }

    /**
     * Mengambil gambar QR code dari WAHA dalam format base64.
     *
     * @param  WhatsappSession  $session  Model sesi WhatsApp.
     * @return array{mime_type: string, data: string}
     *
     * @throws \Exception Jika status sesi bukan scan_qr_code atau gagal mengambil QR dari WAHA.
     */
    public function generateQr(WhatsappSession $session): array
    {
        $status = $session->waha_status;

        if ($status != 'scan_qr_code') {
            if ($status == 'failed') {
                $this->wahaClient->stopSession($session->session_name);
            }
            if ($status != 'starting') {
                $this->wahaClient->startSession($session->session_name);
            }

            throw new \Exception('Session sempat gagal dan sedang dijalankan ulang. Tunggu beberapa detik lalu muat ulang QR.');
        }

        $wahaRes = $this->wahaClient->getQr($session->session_name, 'img');

        if ($wahaRes->failed()) {
            throw new \Exception('Gagal mengambil QR code dari WAHA');
        }

        $mimeType = ! empty($wahaRes->header('Content-Type')) ? $wahaRes->header('Content-Type') : 'image/png';
        $data = base64_encode($wahaRes->body());

        return [
            'mime_type' => $mimeType,
            'data' => $data,
        ];
    }

    /**
     * Menyinkronkan daftar percakapan (chat) dari WAHA ke database lokal dengan cache 5 menit.
     *
     * @param  WhatsappSession  $session  Model sesi WhatsApp.
     * @param  bool  $refresh  Jika true, menghapus cache sebelum melakukan sinkronisasi ulang.
     */
    public function syncChats(WhatsappSession $session, bool $refresh = false): void
    {
        $sessionId = $session->id;
        $userId = $session->user->id;
        $sessionName = $session->session_name;
        $cacheKey = "waha.chats.synced.{$sessionName}";

        if ($refresh) {
            Cache::forget($cacheKey);
        }

        if (! Cache::has($cacheKey)) {
            $wahaRes = $this->wahaClient->getChats($sessionName);

            if ($wahaRes->failed()) {
                return;
            }

            $datum = $wahaRes->json() ?? [];

            foreach ($datum as $data) {
                $chatId = $data['id'] ?? null;

                if (! is_string($chatId) || $chatId === '') {
                    continue;
                }

                Chat::updateOrCreate(
                    [
                        'user_id' => $userId,
                        'whatsapp_session_id' => $sessionId,
                        'whatsapp_id' => $chatId,
                    ],
                    [
                        'name' => $data['name'] ?? $chatId,
                        'type' => str_ends_with($chatId, '@g.us') ? 'group' : 'contact',
                    ]
                );
            }

            Cache::put($cacheKey, true, now()->addMinutes(5));
        }
    }
}
