<?php

namespace Tests\Feature;

use App\Jobs\IndexAttachmentEmbedding;
use App\Models\Attachment;
use App\Models\Chat;
use App\Models\Link;
use App\Models\Message;
use App\Models\Task;
use App\Models\User;
use App\Models\WhatsappSession;
use App\Services\WahaMessageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WahaMessageServiceTest extends TestCase
{
    use RefreshDatabase;

    private function payload(string $whatsappId, string $body, array $media = []): array
    {
        return [
            'event' => 'message',
            'id' => $whatsappId,
            'body' => $body,
            'from' => '628123456789@c.us',
            'timestamp' => now()->timestamp,
            '_data' => [
                'chat' => ['_serialized' => '628987654321@c.us', 'name' => 'Grup Kelas'],
                'sender' => ['_serialized' => '628123456789@c.us'],
                'notifyName' => 'Budi',
            ],
            '_media' => $media,
        ];
    }

    public function test_menyimpan_pesan_dari_chat_yang_dilacak(): void
    {
        $session = WhatsappSession::factory()->create();
        $chat = Chat::factory()->tracked()->create([
            'user_id' => $session->user_id,
            'whatsapp_session_id' => $session->id,
            'whatsapp_id' => '628987654321@c.us',
        ]);

        $result = app(WahaMessageService::class)->storeMessage($session, $this->payload('MSG1', 'Tugas dikumpulkan Jumat'));

        $this->assertFalse($result['skipped']);
        $this->assertNotNull($result['message']);
        $this->assertSame($chat->id, $result['message']->chat_id);
        $this->assertSame($session->user_id, $result['message']->user_id);
        $this->assertSame('Budi', $result['message']->sender_name);
        $this->assertSame(1, Message::where('chat_id', $chat->id)->count());
    }

    public function test_menyimpan_pesan_dengan_payload_noweb(): void
    {
        $session = WhatsappSession::factory()->create();
        $chat = Chat::factory()->tracked()->create([
            'user_id' => $session->user_id,
            'whatsapp_session_id' => $session->id,
            'whatsapp_id' => '120363000000000000@g.us',
        ]);
        $payload = [
            'id' => 'false_120363000000000000@g.us_ABC123_11111111111111@lid',
            'timestamp' => 1798722770,
            'from' => '120363000000000000@g.us',
            'fromMe' => false,
            'source' => 'app',
            'body' => 'Test',
            'to' => '120363000000000000@g.us',
            'participant' => '11111111111111@lid',
            'hasMedia' => false,
            'media' => null,
            '_data' => [
                'key' => [
                    'remoteJid' => '120363000000000000@g.us',
                    'fromMe' => false,
                    'id' => 'ABC123',
                    'participant' => '11111111111111@lid',
                    'participantAlt' => '6281111111111@s.whatsapp.net',
                    'addressingMode' => 'lid',
                ],
                'messageTimestamp' => 1798722770,
                'pushName' => 'Pengirim Contoh',
                'broadcast' => false,
                'message' => ['conversation' => 'Test'],
                'status' => 3,
            ],
        ];

        $result = app(WahaMessageService::class)->storeMessage($session, $payload);

        $this->assertFalse($result['skipped']);
        $this->assertSame($chat->id, $result['message']->chat_id);
        $this->assertSame('11111111111111@lid', $result['message']->sender_id);
        $this->assertSame('Pengirim Contoh', $result['message']->sender_name);
    }

    public function test_mencocokkan_payload_kontak_noweb_dengan_remote_jid_alt(): void
    {
        $session = WhatsappSession::factory()->create();
        $chat = Chat::factory()->tracked()->create([
            'user_id' => $session->user_id,
            'whatsapp_session_id' => $session->id,
            'whatsapp_id' => '6281111111111@s.whatsapp.net',
        ]);
        $payload = [
            'id' => 'false_11111111111111@lid_ABC123',
            'timestamp' => 1798722657,
            'from' => '11111111111111@lid',
            'fromMe' => false,
            'body' => 'Test',
            'hasMedia' => false,
            'media' => null,
            '_data' => [
                'key' => [
                    'remoteJid' => '11111111111111@lid',
                    'remoteJidAlt' => '6281111111111@s.whatsapp.net',
                    'fromMe' => false,
                    'id' => 'ABC123',
                    'participant' => null,
                    'addressingMode' => 'lid',
                ],
                'messageTimestamp' => 1798722657,
                'pushName' => 'Pengirim Contoh',
                'message' => ['extendedTextMessage' => ['text' => 'Test']],
                'status' => 3,
            ],
        ];

        $result = app(WahaMessageService::class)->storeMessage($session, $payload);

        $this->assertFalse($result['skipped']);
        $this->assertSame($chat->id, $result['message']->chat_id);
        $this->assertSame('Pengirim Contoh', $result['message']->sender_name);
    }

    public function test_menyimpan_semua_link_dari_body_tanpa_menduplikasi_url_yang_sama(): void
    {
        $session = WhatsappSession::factory()->create();
        Chat::factory()->tracked()->create([
            'user_id' => $session->user_id,
            'whatsapp_session_id' => $session->id,
            'whatsapp_id' => '628987654321@c.us',
        ]);
        $payload = $this->payload(
            'MSG-LINK',
            'Baca (https://contoh.test/modul?a=1&b=2), lalu https://lain.test/materi. Ulang: https://contoh.test/modul?a=1&b=2',
        );

        $result = app(WahaMessageService::class)->storeMessage($session, $payload);
        app(WahaMessageService::class)->storeMessage($session, $payload);

        $this->assertSame([
            'https://contoh.test/modul?a=1&b=2',
            'https://lain.test/materi',
        ], Link::query()->where('message_id', $result['message']->id)->orderBy('id')->pluck('url')->all());
        $this->assertSame(2, Link::query()->where('user_id', $session->user_id)->count());
    }

    public function test_menyimpan_link_yang_dipisahkan_koma_tanpa_spasi(): void
    {
        $session = WhatsappSession::factory()->create();
        Chat::factory()->tracked()->create([
            'user_id' => $session->user_id,
            'whatsapp_session_id' => $session->id,
            'whatsapp_id' => '628987654321@c.us',
        ]);

        app(WahaMessageService::class)->storeMessage(
            $session,
            $this->payload('MSG-LINK-KOMA', 'https://satu.test,https://dua.test'),
        );

        $this->assertSame([
            'https://dua.test',
            'https://satu.test',
        ], Link::query()->orderBy('url')->pluck('url')->all());
    }

    public function test_mengabaikan_link_lama_saat_body_tanpa_url(): void
    {
        $session = WhatsappSession::factory()->create();
        Chat::factory()->tracked()->create([
            'user_id' => $session->user_id,
            'whatsapp_session_id' => $session->id,
            'whatsapp_id' => '628987654321@c.us',
        ]);
        $payload = $this->payload('MSG-TANPA-LINK', 'Tidak ada tautan');
        $payload['_data']['links'] = [['link' => 'https://lama.test']];

        app(WahaMessageService::class)->storeMessage($session, $payload);

        $this->assertSame(0, Link::query()->count());
    }

    public function test_menolak_pesan_dari_chat_yang_tidak_dilacak(): void
    {
        $session = WhatsappSession::factory()->create();
        Chat::factory()->create([
            'user_id' => $session->user_id,
            'whatsapp_session_id' => $session->id,
            'whatsapp_id' => '628987654321@c.us',
            'is_tracked' => false,
        ]);

        $result = app(WahaMessageService::class)->storeMessage($session, $this->payload('MSG2', 'Baca https://contoh.test'));

        $this->assertTrue($result['skipped']);
        $this->assertNull($result['message']);
        $this->assertSame(0, Message::count());
        $this->assertSame(0, Link::count());
    }

    public function test_pesan_dari_chat_yang_belum_dipilih_tidak_disimpan(): void
    {
        $session = WhatsappSession::factory()->create();

        $result = app(WahaMessageService::class)->storeMessage($session, $this->payload('MSG3', 'Hai'));

        $this->assertTrue($result['skipped']);
        $this->assertNull($result['chat']);
        $this->assertNull($result['message']);
        $this->assertSame(0, Chat::count());
        $this->assertSame(0, Message::count());
    }

    public function test_idempoten_pesan_yang_sama_tidak_menduplikasi(): void
    {
        $session = WhatsappSession::factory()->create();
        Chat::factory()->tracked()->create([
            'user_id' => $session->user_id,
            'whatsapp_session_id' => $session->id,
            'whatsapp_id' => '628987654321@c.us',
        ]);

        $service = app(WahaMessageService::class);

        $service->storeMessage($session, $this->payload('MSG4', 'Pesan sama'));
        $result = $service->storeMessage($session, $this->payload('MSG4', 'Pesan sama'));

        $this->assertSame(1, Message::count());
        $this->assertFalse($result['message']->wasRecentlyCreated);
    }

    public function test_menyimpan_metadata_lampiran_tanpa_mengunduh_saat_preferensi_mati(): void
    {
        $user = User::factory()->create(['auto_download_media' => false, 'auto_detect_tasks' => false]);
        $session = WhatsappSession::factory()->for($user)->create();
        Chat::factory()->for($user)->for($session, 'whatsappSession')->tracked()->create([
            'whatsapp_id' => '628987654321@c.us',
        ]);
        Storage::fake('local');
        Queue::fake([IndexAttachmentEmbedding::class]);
        Http::fake();

        $payload = $this->payload('MSG-MEDIA', 'Tugas dikumpulkan Jumat');
        $payload['media'] = [
            'filename' => 'materi.pdf',
            'url' => '/api/files/materi.pdf',
            'mimetype' => 'application/pdf',
        ];

        $result = app(WahaMessageService::class)->storeMessage($session, $payload);

        $this->assertFalse($result['skipped']);
        $attachment = Attachment::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame('materi.pdf', $attachment->filename);
        $this->assertNull($attachment->path);
        $this->assertSame(0, Task::query()->where('user_id', $user->id)->count());
        Http::assertNothingSent();
        Queue::assertPushed(IndexAttachmentEmbedding::class, fn (IndexAttachmentEmbedding $job) => $job->attachment->is($attachment));
    }

    public function test_mengunduh_media_saat_preferensi_aktif(): void
    {
        $user = User::factory()->create(['auto_download_media' => true, 'auto_detect_tasks' => false]);
        $session = WhatsappSession::factory()->for($user)->create();
        Chat::factory()->for($user)->for($session, 'whatsappSession')->tracked()->create([
            'whatsapp_id' => '628987654321@c.us',
        ]);
        Storage::fake('local');
        Queue::fake([IndexAttachmentEmbedding::class]);
        Http::fake(['*/api/files/materi.pdf' => Http::response('isi file', 200)]);

        $payload = $this->payload('MSG-MEDIA-AKTIF', 'Materi perkuliahan');
        $payload['media'] = [
            'filename' => 'materi.pdf',
            'url' => '/api/files/materi.pdf',
            'mimetype' => 'application/pdf',
        ];

        app(WahaMessageService::class)->storeMessage($session, $payload);

        $attachment = Attachment::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertNotNull($attachment->path);
        Storage::disk('local')->assertExists($attachment->path);
        $this->assertSame('isi file', Storage::disk('local')->get($attachment->path));
        Http::assertSentCount(1);
        Queue::assertPushed(IndexAttachmentEmbedding::class, fn (IndexAttachmentEmbedding $job) => $job->attachment->is($attachment));
    }

    public function test_membuat_tugas_terdeteksi_dari_pesan_berkata_kunci(): void
    {
        $session = WhatsappSession::factory()->create();
        $chat = Chat::factory()->tracked()->create([
            'user_id' => $session->user_id,
            'whatsapp_session_id' => $session->id,
            'whatsapp_id' => '628987654321@c.us',
        ]);

        $result = app(WahaMessageService::class)->storeMessage($session, $this->payload('MSG5', 'Tugas ini dikumpulkan sebelum Jumat, deadline jangan lewat'));

        $task = Task::where('message_id', $result['message']->id)->first();

        $this->assertNotNull($task);
        $this->assertSame(Task::STATUS_DETECTED, $task->status);
        $this->assertSame($session->user_id, $task->user_id);
        $this->assertSame($chat->name, $task->course);
    }
}
