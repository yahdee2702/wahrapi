<?php
namespace App\Services;

use App\Models\Chat;
use App\Models\User;
use App\Models\WhatsappSession;
use App\Services\WahaClient;
use Cache;
use Date;
use Illuminate\Support\Collection;
use Str;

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
