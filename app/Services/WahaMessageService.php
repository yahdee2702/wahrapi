<?php

namespace App\Services;

use App\Jobs\IndexAttachmentEmbedding;
use App\Models\Attachment;
use App\Models\Chat;
use App\Models\Link;
use App\Models\Message;
use App\Models\Task;
use App\Models\WhatsappSession;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Menyimpan pesan dan lampiran dari webhook WAHA ke database dan storage lokal,
 * lalu menjalankan deteksi tugas berbasis heuristik + embedding.
 */
class WahaMessageService
{
    public function __construct(
        private WahaClient $wahaClient,
        private TaskDetectionService $taskDetection,
        private EmbeddingService $embeddings,
    ) {}

    /**
     * Simpan satu event `message` dari WAHA. Idempoten lewat whatsapp_id unik.
     *
     * @param  WhatsappSession  $session  Sesi WAHA pemilik pesan.
     * @param  array<string, mixed>  $payload  Payload event dari WAHA.
     * @return array{message: Message|null, chat: Chat, skipped: bool}
     */
    public function storeMessage(WhatsappSession $session, array $payload): array
    {
        $chat = $this->resolveChat($session, $payload);
        $whatsappId = (string) ($payload['id'] ?? '');

        // Chat baru (belum dilacak) tetap dikembalikan agar pengguna bisa
        // memilihnya, tapi pesannya belum disimpan.
        if (! $chat || ! $chat->is_tracked || $chat->priority <= 0 || $whatsappId === '') {
            return ['message' => null, 'chat' => $chat, 'skipped' => true];
        }

        $message = Message::firstOrCreate(
            ['chat_id' => $chat->id, 'whatsapp_id' => $whatsappId],
            [
                'user_id' => $chat->user_id,
                'sender_id' => (string) ($payload['participant'] ?? $payload['_data']['key']['participant'] ?? $payload['_data']['sender']['_serialized'] ?? $payload['from'] ?? ''),
                'sender_name' => $payload['_data']['pushName'] ?? $payload['_data']['notifyName'] ?? null,
                'body' => $payload['body'] ?? null,
                'sent_at' => isset($payload['timestamp'])
                    ? Carbon::createFromTimestamp((int) $payload['timestamp'])
                    : now(),
            ],
        );

        if ($message->wasRecentlyCreated) {
            $this->storeLinks($message);

            $user = $session->user;
            $this->storeAttachments($message, $payload, (bool) ($user?->auto_download_media ?? true));

            if ($user?->auto_detect_tasks ?? true) {
                $this->detectTask($message, $chat);
            }
        }

        return ['message' => $message, 'chat' => $chat, 'skipped' => false];
    }

    /**
     * Temukan (atau buat) chat dari data webhook, hanya chat yang dilacak.
     */
    protected function resolveChat(WhatsappSession $session, array $payload): ?Chat
    {
        $chatIds = [
            $payload['_data']['id']['remote'] ?? null,
            $payload['_data']['chat']['_serialized'] ?? null,
            $payload['_data']['key']['remoteJidAlt'] ?? null,
            $payload['_data']['key']['remoteJid'] ?? null,
            $payload['from'] ?? null,
            $payload['_data']['from'] ?? null,
        ];

        foreach ($chatIds as $chatId) {
            if (! is_string($chatId) || $chatId === '') {
                continue;
            }

            $chat = $session->chats()->where('whatsapp_id', $chatId)->first();

            if ($chat) {
                return $chat;
            }
        }

        return null;
    }

    /**
     * Catat metadata lampiran; unduh isi file hanya bila pengguna mengizinkan.
     *
     * @param  array<string, mixed>  $payload
     */
    protected function storeAttachments(Message $message, array $payload, bool $autoDownloadMedia): void
    {
        $media = $payload['media'] ?? null;

        if (! is_array($media)) {
            return;
        }

        $filename = (string) ($media['filename'] ?? 'media-'.Str::random(8));
        $url = (string) ($media['url'] ?? '');
        $path = $autoDownloadMedia && $url !== ''
            ? $this->downloadMedia($message, $filename, $url)
            : null;

        $attachment = Attachment::firstOrCreate(
            ['message_id' => $message->id, 'filename' => $filename],
            [
                'user_id' => $message->user_id,
                'mime_type' => $media['mimetype'] ?? $payload['_data']['mimetype'] ?? null,
                'size' => isset($payload['_data']['size']) ? (int) $payload['_data']['size'] : null,
                'disk' => 'local',
                'path' => $path,
            ],
        );

        if ($attachment->wasRecentlyCreated) {
            try {
                IndexAttachmentEmbedding::dispatch($attachment);
            } catch (\Throwable $exception) {
                Log::warning('Gagal menjadwalkan embedding lampiran.', [
                    'attachment_id' => $attachment->id,
                    'exception' => $exception::class,
                ]);
            }
        }
    }

    /**
     * Ekstrak dan simpan semua URL HTTP(S) dari isi pesan.
     */
    protected function storeLinks(Message $message): void
    {
        $body = $message->body ?? '';

        if (! is_string($body) || $body === '') {
            return;
        }

        preg_match_all("~https?://(?:(?!https?://)[^\\s<>\"'])+~i", $body, $matches);

        foreach (array_unique($matches[0]) as $candidate) {
            $url = rtrim($candidate, '.,!?;:)]}');

            if (strlen($url) > 255 || filter_var($url, FILTER_VALIDATE_URL) === false) {
                continue;
            }

            Link::firstOrCreate(
                ['message_id' => $message->id, 'url' => $url],
                [
                    'user_id' => $message->user_id,
                    'is_suspicious' => false,
                ],
            );
        }
    }

    /**
     * Unduh satu media dari WAHA ke disk lokal. Mengembalikan path relatif.
     */
    protected function downloadMedia(Message $message, string $filename, string $url): ?string
    {
        try {
            $response = $this->wahaClient->downloadMedia($url);

            if (! $response->successful()) {
                return null;
            }

            $directory = 'wahrapi/messages/'.$message->chat_id;
            $storedName = $message->id.'-'.Str::slug(pathinfo($filename, PATHINFO_FILENAME)).'-'.Str::random(6).'.'.pathinfo($filename, PATHINFO_EXTENSION ?: 'bin');
            $path = $directory.'/'.rtrim($storedName, '.');

            Storage::disk('local')->put($path, $response->body());

            return $path;
        } catch (\Throwable) {
            // Gagal unduh tidak menggagalkan penyimpanan pesan; path null ditampilkan "Belum tersimpan".
            return null;
        }
    }

    /**
     * Jalankan deteksi tugas dengan konteks pesan sekitar pada hari yang sama.
     */
    protected function detectTask(Message $message, Chat $chat): void
    {
        $day = $message->sent_at->copy()->startOfDay();

        // Konteks: pesan pada hari yang sama, diurutkan waktu, maks 11 (±5 sekitar pesan).
        $context = $chat->messages()
            ->whereDate('sent_at', $day->toDateString())
            ->where('id', '!=', $message->id)
            ->orderBy('sent_at')
            ->limit(11)
            ->get()
            ->all();

        $attachments = $message->attachments->all();

        $result = $this->taskDetection->detect($message, $attachments, $context);

        if (! $result['isTask']) {
            return;
        }

        $task = Task::firstOrCreate(
            ['message_id' => $message->id],
            [
                'user_id' => $message->user_id,
                'whatsapp_session_id' => $chat->whatsapp_session_id,
                'title' => $this->taskDetection->suggestTitle($message, $attachments),
                'course' => $chat->name,
                'source_label' => 'Dari '.($message->sender_name ?: 'Kontak').' · '.$chat->name,
                'from_lecturer' => false,
                'due_at' => null,
                'status' => Task::STATUS_DETECTED,
            ],
        );

        try {
            $task->forceFill([
                'embedding' => $this->embeddings->embed(
                    $task->title."\n".$task->course,
                ),
            ])->save();
        } catch (\Throwable) {
            // Embedding bersifat pelengkap; gagal tidak menggagalkan pembuatan tugas.
        }
    }
}
