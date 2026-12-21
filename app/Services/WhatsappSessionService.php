<?php
namespace App\Services;

use App\Models\Chat;
use App\Models\User;
use App\Models\WhatsappSession;
use App\Services\WahaClient;
use Cache;
use Date;
use Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

class WhatsappSessionService
{
    private WahaClient $wahaClient;

    public function __construct(?WahaClient $wahaClient = null)
    {
        $this->wahaClient = $wahaClient ?: new WahaClient();
    }

    public function createNewSesssion(User $user): ?WhatsappSession
    {
        $initials = $user->name ? Str::initials($user->name, true) : substr(uniqid(), -4);
        $sessionName = $initials . '-' . uniqid();
        $secret_hash = Str::random(64);
        $session = WhatsappSession::create([
            'user_id' => auth()->id(),
            'session_name' => $sessionName,
            'display_name' => ucfirst($sessionName),
            'secret_hash' => $secret_hash,
        ]);

        $webhookUrl = rtrim(config('waha.webhook_base'), '/')
            . route('webhooks.waha', ['session' => $session->session_name], false);

        try {
            $wahaRes = $this->wahaClient->createSession($sessionName, [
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
                                'value' => $secret_hash,
                            ],
                        ],
                    ],
                ],
            ]);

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

    public function prepareSession(WhatsappSession $session)
    {
        $wahaRes = $this->wahaClient->getSession($session->session_name);
        if ($wahaRes->failed()) {
            $error = $wahaRes->json('message') ?? 'Gagal mendapatkan session WhatsApp. Silakan coba lagi.';
            throw new HttpException($wahaRes->getStatusCode() ?: 502, $error);
        }

        $status = $wahaRes->json('status');

        $this->restartSessionFromStatus($session, $status);
    }

    public function restartSessionFromStatus(WhatsappSession $session, string $status)
    {
        if ($status == 'WORKING') {
            $this->connect($session);
            return;
        }

        if ($status == 'SCAN_QR_CODE' && $session->connected_at) {
            $this->disconnect($session);
        }

        if (in_array($status, ['STOPPED', 'FAILED'])) {
            if ($status == 'FAILED') {
                $this->wahaClient->stopSession($session->session_name);

                $this->disconnect($session);
            }

            $this->wahaClient->startSession($session->session_name);
        }
    }

    public function connect(WhatsappSession $session)
    {
        $session->connected_at = Date::now();
        $session->status = 'connected';
        $session->save();
    }

    public function disconnect(WhatsappSession $session)
    {
        if ($session->connected_at) {
            $session->connected_at = null;
            $session->status = 'disconnected';
            $session->save();
        }
    }

    public function proceedToStep(WhatsappSession $session, int $nextStep)
    {
        $this->canProceedToStep($session, $nextStep);
        $session->current_step = $nextStep;
        $session->save();
    }

    public function canProceedToStep(WhatsappSession $session, int $nextStep)
    {
        $current_step = $session->current_step;
        if ($current_step == 1 && $nextStep == 2) {
            // Verifikasi step 1 - Cek jika sudah konek
            $wahaRes = $this->wahaClient->getSession($session->session_name);
            $status = $wahaRes->json('status');

            if (!$session->connected_at || $status != 'WORKING') {
                $this->restartSessionFromStatus($session, $status);
                throw new \Exception('Tidak dapat melanjutkan ke step 2');
            }
        } elseif ($current_step == 2 && $nextStep == 3) {
            // Verifikasi step 2 - Cek sudah ada 1 percakapan yang ditracking
            $tracked_chats = Chat::where('whatsapp_session_id', $session->id)
                ->where('is_tracked', true)
                ->where('priority', '>', '0')
                ->exists();

            if ($tracked_chats) {
                throw new \Exception('Tidak dapat melanjutkan ke step 3');
            }
        } else if ($nextStep == 4) {
            // Verifikasi step 3 - Cek jika step sebelumnya sudah dilakukan
            if ($current_step != 3) {
                throw new \Exception('Tidak dapat menyelesaikan step jika step sebelumnya belum selesai');
            } else {
                return;
            }
        }

        throw new \Exception("Step tidak valid");
    }

    public function redirectRoute(User $user, ?WhatsappSession $session = null, ?int $expectedStep = null): ?string
    {
        if ($session) {
            return $this->redirectRouteByStep($session, $expectedStep);
        }

        $sessions = WhatsappSession::where('user_id', $user->id)->get();

        $incomplete_sessions = WhatsappSession::where('user_id', $user->id)
            ->whereNull('completed_at')
            ->count();

        if (count($sessions) > 0 && $incomplete_sessions == 0) {
            return null;
        }

        return "koneksi.create";
    }

    public function redirectRouteByStep(WhatsappSession $session, int $expectedStep): ?string
    {
        $currentStep = $session->current_step;
        if ($currentStep != 1 && $session->status != 'connected' || $session->connected_at) {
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

    public function generateQr(WhatsappSession $session)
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

    public function syncChats(WhatsappSession $session, bool $refresh = false)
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
