<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class WahaClient
{
    protected string $baseUrl;
    protected ?string $apiKey;
    protected int $timeout;

    public function __construct(
        ?string $host = null,
        ?int $port = null,
        ?string $apiKey = null,
        ?int $timeout = null,
    ) {
        $baseUrl = (config('waha.ssl') ? 'https://' : 'http://') . ($host ?? config('waha.host')) . ':' . ($port ?? config('waha.port'));
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->apiKey = $apiKey ?? config('waha.api_key');
        $this->timeout = $timeout ?? (int) config('waha.timeout', 30);
        $this->timeout = 30;
    }

    protected function client(array $headers = []): PendingRequest
    {
        $request = Http::baseUrl($this->baseUrl)
            ->timeout($this->timeout)
            ->acceptJson();

        if (! empty($this->apiKey)) {
            $request->withHeaders(array_merge($headers, [
                'X-Api-Key' => $this->apiKey,
            ]));
        }

        return $request;
    }

    public function getSessions(bool $all = false): Response
    {
        return $this->client()->get('/api/sessions', [
            'all' => $all ? 'true' : 'false',
        ]);
    }

    public function getSession(string $session): Response
    {
        return $this->client()->get("/api/sessions/{$session}");
    }

    public function createSession(string $name, array $config = []): Response
    {
        return $this->client()->post('/api/sessions', [
            'name' => $name,
            'config' => $config,
        ]);

    }

    public function startSession(string $session): Response
    {
        return $this->client()->post("/api/sessions/{$session}/start");
    }

    public function stopSession(string $session): Response
    {
        return $this->client()->post("/api/sessions/{$session}/stop");
    }

    public function deleteSession(string $session): Response
    {
        return $this->client()->delete("/api/sessions/{$session}");
    }

    public function getQr(string $session, string $format = 'image'): Response
    {
        return $this->client([
            'Accept' => $format === 'image' ? 'image/png' : 'application/json',
        ])->get("/api/{$session}/auth/qr", [
            'format' => $format,
        ]);
    }

    public function sendText(string $session, string $chatId, string $text): Response
    {
        return $this->client()->post('/api/sendText', [
            'session' => $session,
            'chatId' => $chatId,
            'text' => $text,
        ]);
    }

    public function getContacts(string $session): Response
    {
        return $this->client()->get('/api/contacts/all', [
            'session' => $session,
        ]);
    }

    public function getGroups(string $session, ?int $limit = null, ?int $offset = null): Response
    {
        $query = array_filter([
            'limit' => $limit,
            'offset' => $offset,
        ], fn ($v) => ! is_null($v));

        return $this->client()->get("/api/{$session}/groups", $query);
    }

    public function getChats(string $session): Response
    {
        return $this->client()->get("/api/{$session}/chats");
    }
}
