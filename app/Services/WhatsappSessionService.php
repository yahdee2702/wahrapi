<?php

namespace App\Services;

use App\Models\Chat;
use App\Models\User;
use App\Models\WhatsappSession;
use App\Services\WahaClient;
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
     * @param WahaClient $wahaClient Client HTTP untuk berkomunikasi dengan WAHA API.
     */
    public function __construct(private WahaClient $wahaClient) {}

    /**
     * Membuat sesi WhatsApp baru di database dan mendaftarkannya ke WAHA.
     *
     * @param User $user Pengguna pemilik sesi.
     * @return WhatsappSession|null
     * @throws \Exception Jika gagal membuat sesi di WAHA.
     */
    public function createNewSesssion(User $user): ?WhatsappSession
    {
        $initials = $user->name ? Str::initials($user->name, true) : substr(uniqid(), -4);
        $sessionName = $initials . '-' . uniqid();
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
                throw new \Exception($error);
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
     * @param string $sessionName Nama sesi yang didaftarkan
     * @param string $secretHash Hash untuk header webhook; divalidasi ketika pesan dari webhook masuk
     * @return Response
     */
    public function createWahaSession(string $sessionName, string $secretHash): Response {
        $webhookUrl = rtrim(config('waha.webhook_base'), '/')
            . route('webhooks.waha', ['session' => $sessionName], false);
        return $this->wahaClient->createSession($sessionName, [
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
     * Menghapus sesi yang ada di WAHA agar bisa dipersiapkan kembali
     *
     * @param WhatsappSession $session Sesi yang ingin dihapus.
     * @return void
     * @throws \Exception Jika gagal menghapus dari daftar sesi WAHA atau ketika mendaftar ulang
     */
    public function resetSession(WhatsappSession $session): void {
        $this->wahaClient->deleteSession($session->session_name);
        $this->createWahaSession($session->session_name, $session->secret_hash);
        $session->disconnect();
    }

    /**
     * Mengambil status terbaru sesi dari WAHA dan menyelaraskan state lokalnya.
     *
     * @param WhatsappSession $session Model sesi WhatsApp.
     * @return void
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
     * @param WhatsappSession $session Model sesi WhatsApp.
     * @param string $status Status sesi dari WAHA (misal: WORKING, SCAN_QR_CODE, STOPPED, FAILED).
     * @return void
     */
    public function restartSessionFromStatus(WhatsappSession $session, string $status): void
    {
        if ($status == 'WORKING') {
            $session->connect();
            return;
        }

        if ($status == 'SCAN_QR_CODE' && $session->connected_at) {
            $session->disconnect();
        }

        if (in_array($status, ['STOPPED', 'FAILED'])) {
            if ($status == 'FAILED') {
                $this->wahaClient->stopSession($session->session_name);

                $session->disconnect();
            }

            $this->wahaClient->startSession($session->session_name);
        }
    }

    /**
     * Memvalidasi lalu memindahkan sesi ke langkah (step) berikutnya.
     *
     * @param WhatsappSession $session Model sesi WhatsApp.
     * @param int $nextStep Nomor langkah tujuan.
     * @return void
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
     * @param WhatsappSession $session Model sesi WhatsApp.
     * @param int $nextStep Nomor langkah tujuan.
     * @return void
     * @throws \Exception Jika validasi langkah gagal atau step tidak valid.
     */
    public function canProceedToStep(WhatsappSession $session, int $nextStep): void
    {
        $currentStep = $session->current_step;
        if ($currentStep == 1 && $nextStep == 2) {
            // Verifikasi step 1 - Cek jika sudah konek
            $wahaRes = $this->wahaClient->getSession($session->session_name);
            $status = $wahaRes->json('status');

            if (!$session->connected_at || $status != 'WORKING') {
                $this->restartSessionFromStatus($session, $status);
                throw new \Exception('Tidak dapat melanjutkan ke step 2');
            }

            return;
        } elseif ($currentStep == 2 && $nextStep == 3) {
            // Verifikasi step 2 - Cek sudah ada 1 percakapan yang ditracking
            $tracked_chats = Chat::where('whatsapp_session_id', $session->id)
                ->where('is_tracked', true)
                ->where('priority', '>', '0')
                ->exists();

            if (!$tracked_chats) {
                throw new \Exception('Tidak dapat melanjutkan ke step 3');
            }

            return;
        } else if ($nextStep == 4) {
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
     * @param WhatsappSession $session Model sesi WhatsApp.
     * @param int $previousStep Nomor langkah tujuan.
     * @return void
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
     * @param WhatsappSession $session Model sesi WhatsApp.
     * @param int $previousStep Nomor langkah tujuan.
     * @return void
     * @throws \Exception Jika validasi langkah gagal atau step tidak valid.
     */
    public function canRetreatToStep(WhatsappSession $session, int $previousStep): void
    {
        $current_step = $session->current_step;
        if ($current_step == 2 && $previousStep == 1) {
            try {
                $this->resetSession($session);
                $session->current_step = 1;
                $session->save();
            } catch (\Exception $_) {
                throw new \Exception('Tidak dapat mundur ke step 1');
            }
            return;
        } elseif ($current_step == 3 && $previousStep == 2) {
            return;
        }

        throw new \Exception("Step tidak valid");
    }

    /**
     * Menentukan nama route tujuan redirect berdasarkan ketersediaan dan kelengkapan sesi pengguna.
     *
     * @param User $user Pengguna yang sedang aktif.
     * @param WhatsappSession|null $session Sesi spesifik yang sedang diakses (opsional).
     * @param int|null $expectedStep Nomor step yang diharapkan pada halaman saat ini.
     * @return string|null Nama route redirect, atau null jika tidak perlu redirect.
     */
    public function redirectRoute(User $user, ?WhatsappSession $session = null, ?int $expectedStep = null): ?string
    {
        if ($session) {
            return $this->redirectRouteByStep($session, $expectedStep);
        }

        $sessions = WhatsappSession::where('user_id', $user->id)->get();

        $incomplete_sessions = WhatsappSession::where('user_id', $user->id)
            ->whereNull('completed_at')
            ->count();

        if (count($sessions) > 0 || $incomplete_sessions == 0) {
            return null;
        }

        return "koneksi.create";
    }

    /**
     * Menentukan nama route redirect berdasarkan step sesi saat ini dan step yang diharapkan.
     *
     * @param WhatsappSession $session Model sesi WhatsApp.
     * @param int $expectedStep Nomor step yang diharapkan pada halaman saat ini.
     * @return string|null Nama route redirect, atau null jika tidak perlu redirect.
     */
    public function redirectRouteByStep(WhatsappSession $session, int $expectedStep): ?string
    {
        $currentStep = $session->current_step;
        if ($currentStep != 1 && ($session->status != 'connected' || !$session->connected_at)) {
            return null;
        }

        if ($currentStep == $expectedStep) {
            return null;
        }

        if ($currentStep == 4) {
            return null;
        }

        if ($currentStep == 1 && $session->status == 'connected' && $session->connected_at) {
            return null;
        }

        return 'koneksi.step' . $session->current_step;
    }

    /**
     * Mengambil gambar QR code dari WAHA dalam format base64.
     *
     * @param WhatsappSession $session Model sesi WhatsApp.
     * @return array{mime_type: string, data: string}
     * @throws \Exception Jika status sesi bukan SCAN_QR_CODE atau gagal mengambil QR dari WAHA.
     */
    public function generateQr(WhatsappSession $session): array
    {
        $wahaRes = $this->wahaClient->getSession($session->session_name);
        $status = $wahaRes->json('status');

        if ($status != 'SCAN_QR_CODE') {
            if ($status == 'FAILED' || $status == 'STARTING') {
                $this->wahaClient->stopSession($session->session_name);
            }
            $this->wahaClient->startSession($session->session_name);

            throw new \Exception('Session sempat gagal dan sedang dijalankan ulang. Tunggu beberapa detik lalu muat ulang QR.');
        }

        $wahaRes = $this->wahaClient->getQr($session->session_name, 'img');

        if ($wahaRes->failed()) {
            throw new \Exception('Gagal mengambil QR code dari WAHA');
        }

        $mimeType = !empty($wahaRes->header('Content-Type')) ? $wahaRes->header('Content-Type') : 'image/png';
        $data = base64_encode($wahaRes->body());

        return [
            'mime_type' => $mimeType,
            'data' => $data,
        ];
    }

    /**
     * Menyinkronkan daftar percakapan (chat) dari WAHA ke database lokal dengan cache 5 menit.
     *
     * @param WhatsappSession $session Model sesi WhatsApp.
     * @param bool $refresh Jika true, menghapus cache sebelum melakukan sinkronisasi ulang.
     * @return void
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

        if (!Cache::has($cacheKey)) {
            $wahaRes = $this->wahaClient->getChats($sessionName);

            if ($wahaRes->failed()) {
                return;
            }

            $datum = $wahaRes->json() ?? [];

            foreach ($datum as $data) {
                if (!isset($data['id']['user'])) {
                    continue;
                }

                Chat::updateOrCreate(
                    ['whatsapp_id' => $data['id']['user']],
                    [
                        'name' => $data['name'] ?? $data['id']['user'],
                        'type' => ($data['isGroup'] ?? false) === true ? 'group' : 'contact',
                        'user_id' => $userId,
                        'whatsapp_session_id' => $sessionId,
                    ]
                );
            }

            Cache::put($cacheKey, true, now()->addMinutes(5));
        }
    }
}
