<?php

namespace Tests\Feature;

use App\Models\Chat;
use App\Models\Message;
use App\Models\Task;
use App\Models\WhatsappSession;
use App\Services\WahaMessageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_menolak_pesan_dari_chat_yang_tidak_dilacak(): void
    {
        $session = WhatsappSession::factory()->create();
        Chat::factory()->create([
            'user_id' => $session->user_id,
            'whatsapp_session_id' => $session->id,
            'whatsapp_id' => '628987654321@c.us',
            'is_tracked' => false,
        ]);

        $result = app(WahaMessageService::class)->storeMessage($session, $this->payload('MSG2', 'Hai'));

        $this->assertTrue($result['skipped']);
        $this->assertNull($result['message']);
        $this->assertSame(0, Message::count());
    }

    public function test_membuat_chat_baru_yang_belum_dilacak_saat_pesan_masuk(): void
    {
        $session = WhatsappSession::factory()->create();

        $result = app(WahaMessageService::class)->storeMessage($session, $this->payload('MSG3', 'Hai'));

        // Chat baru dikembalikan, tapi pesannya belum disimpan karena belum dilacak.
        $this->assertTrue($result['skipped']);
        $chat = $result['chat'];
        $this->assertNotNull($chat);
        $this->assertFalse((bool) $chat->is_tracked);
        $this->assertSame($session->user_id, $chat->user_id);
        $this->assertSame('contact', $chat->type);
        $this->assertNull($result['message']);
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
