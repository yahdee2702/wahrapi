<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * HTTP client service untuk berinteraksi dengan WAHA (WhatsApp HTTP API).
 */
class WahaClient
{
    protected string $baseUrl;

    protected ?string $apiKey;

    protected int $timeout;

    /**
     * Inisialisasi konfigurasi koneksi WAHA.
     *
     * @param  string|null  $host  Hostname atau alamat IP server WAHA.
     * @param  int|null  $port  Port server WAHA.
     * @param  string|null  $apiKey  API key untuk autentikasi header X-Api-Key.
     * @param  int|null  $timeout  Batas waktu request dalam detik.
     */
    public function __construct(
        ?string $host = null,
        ?int $port = null,
        ?string $apiKey = null,
        ?int $timeout = null,
    ) {
        $baseUrl = (config('waha.ssl') ? 'https://' : 'http://').($host ?? config('waha.host')).':'.($port ?? config('waha.port'));
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->apiKey = $apiKey ?? config('waha.api_key');
        $this->timeout = $timeout ?? (int) config('waha.timeout', 30);
    }

    /**
     * Membuat instance PendingRequest dasar dengan konfigurasi URL, timeout, dan header.
     *
     * @param  array<string, string>  $headers  Header tambahan untuk dikirim bersama request.
     */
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

    /**
     * Mengambil daftar seluruh sesi WhatsApp.
     *
     * @param  bool  $all  Jika true, menyertakan sesi yang sedang berhenti (stopped).
     */
    public function getSessions(bool $all = false): Response
    {
        return $this->client()->get('/api/sessions', [
            'all' => $all ? 'true' : 'false',
        ]);
    }

    /**
     * Mengambil detail informasi satu sesi WhatsApp.
     *
     * @param  string  $session  Nama sesi.
     */
    public function getSession(string $session): Response
    {
        return $this->client()->get("/api/sessions/{$session}");
    }

    /**
     * Membuat sesi WhatsApp baru.
     *
     * @param  string  $name  Nama sesi yang akan dibuat.
     * @param  array<string, mixed>  $config  Konfigurasi tambahan untuk sesi (misal: webhooks, proxy).
     */
    public function createSession(string $name, array $config = []): Response
    {
        return $this->client()->post('/api/sessions', [
            'name' => $name,
            'config' => $config,
        ]);
    }

    /**
     * Memulai sesi WhatsApp yang ada.
     *
     * @param  string  $session  Nama sesi.
     */
    public function startSession(string $session): Response
    {
        return $this->client()->post("/api/sessions/{$session}/start");
    }

    /**
     * Menghentikan sesi WhatsApp yang sedang berjalan.
     *
     * @param  string  $session  Nama sesi.
     */
    public function stopSession(string $session): Response
    {
        return $this->client()->post("/api/sessions/{$session}/stop");
    }

    /**
     * Menghapus sesi WhatsApp secara permanen.
     *
     * @param  string  $session  Nama sesi.
     */
    public function deleteSession(string $session): Response
    {
        return $this->client()->delete("/api/sessions/{$session}");
    }

    /**
     * Keluar dari sesi WhatsApp.
     *
     * @param  string  $session  Nama sesi.
     */
    public function logoutSession(string $session): Response
    {
        return $this->client()->post("/api/sessions/{$session}/logout");
    }

    /**
     * Mengambil kode QR untuk autentikasi sesi WhatsApp.
     *
     * @param  string  $session  Nama sesi.
     * @param  string  $format  Format keluaran QR ('image' untuk PNG atau 'raw').
     */
    public function getQr(string $session, string $format = 'image'): Response
    {
        return $this->client([
            'Accept' => $format === 'image' ? 'image/png' : 'application/json',
        ])->get("/api/{$session}/auth/qr", [
            'format' => $format,
        ]);
    }

    /**
     * Mengirim pesan teks ke chat atau kontak tertentu.
     *
     * @param  string  $session  Nama sesi pengirim.
     * @param  string  $chatId  ID tujuan chat (misal: '6281234567890@c.us' atau ID grup '@g.us').
     * @param  string  $text  Isi pesan teks yang akan dikirim.
     */
    public function sendText(string $session, string $chatId, string $text): Response
    {
        return $this->client()->post('/api/sendText', [
            'session' => $session,
            'chatId' => $chatId,
            'text' => $text,
        ]);
    }

    /**
     * Mengambil seluruh daftar kontak pada sesi tertentu.
     *
     * @param  string  $session  Nama sesi.
     */
    public function getContacts(string $session): Response
    {
        return $this->client()->get('/api/contacts/all', [
            'session' => $session,
        ]);
    }

    /**
     * Mengambil daftar grup pada sesi tertentu dengan dukungan pagination.
     *
     * @param  string  $session  Nama sesi.
     * @param  int|null  $limit  Jumlah maksimum grup yang dikembalikan.
     * @param  int|null  $offset  Posisi awal data grup yang dilewati.
     */
    public function getGroups(string $session, ?int $limit = null, ?int $offset = null): Response
    {
        $query = array_filter([
            'limit' => $limit,
            'offset' => $offset,
        ], fn ($v) => ! is_null($v));

        return $this->client()->get("/api/{$session}/groups", $query);
    }

    /**
     * Mengambil daftar percakapan (chat) pada sesi tertentu, diurutkan dari pesan terbaru.
     *
     * @param  string  $session  Nama sesi.
     * @param  int  $limit  Jumlah maksimal chat yang diambil.
     * @param  int  $offset  Jumlah chat yang dilewati untuk pagination.
     */
    public function getChats(string $session, int $limit = 30, int $offset = 0): Response
    {
        return $this->client()->get("/api/{$session}/chats?limit={$limit}&offset={$offset}");
    }

    /**
     * Mengunduh media (file/gambar) dari pesan WAHA berdasarkan URL media.
     *
     * URL media dari WAHA bersifat relatif terhadap host WAHA, jadi request
     * memakai base URL WAHA dan header API key yang sama seperti endpoint lain.
     *
     * @param  string  $url  URL media dari payload `_media` WAHA.
     * @return Response Respons berisi body file media.
     */
    public function downloadMedia(string $url): Response
    {
        $path = str($url)->startsWith('http')
            ? parse_url($url, PHP_URL_PATH)
            : $url;

        return $this->client()->get((string) $path);
    }
}
