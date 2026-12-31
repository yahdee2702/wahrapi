<?php

namespace Tests\Feature;

use App\Models\Chat;
use App\Models\WhatsappSession;
use App\Services\WhatsappSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsappSessionServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_menyinkronkan_chat_noweb_dengan_id_string_dan_tipe_dari_jid(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            '*/api/*/chats?limit=30&offset=0' => Http::response([
                [
                    'id' => '6281111111111@s.whatsapp.net',
                    'name' => 'Kontak Contoh',
                ],
                [
                    'id' => '120363000000000000@g.us',
                    'name' => 'Group Belajar',
                ],
            ]),
        ]);
        $session = WhatsappSession::factory()->create();

        app(WhatsappSessionService::class)->syncChats($session, refresh: true);

        $contact = Chat::query()
            ->where('whatsapp_session_id', $session->id)
            ->where('whatsapp_id', '6281111111111@s.whatsapp.net')
            ->firstOrFail();
        $group = Chat::query()
            ->where('whatsapp_session_id', $session->id)
            ->where('whatsapp_id', '120363000000000000@g.us')
            ->firstOrFail();

        $this->assertSame('contact', $contact->type);
        $this->assertSame('Kontak Contoh', $contact->name);
        $this->assertSame('group', $group->type);
        $this->assertSame('Group Belajar', $group->name);
        $this->assertSame($session->user_id, $contact->user_id);
        $this->assertSame($session->user_id, $group->user_id);
    }
}
