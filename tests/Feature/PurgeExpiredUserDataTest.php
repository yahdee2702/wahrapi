<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\Chat;
use App\Models\Link;
use App\Models\Message;
use App\Models\Task;
use App\Models\User;
use App\Models\WhatsappSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PurgeExpiredUserDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_hanya_menghapus_data_yang_melewati_retensi_setiap_pengguna(): void
    {
        Storage::fake('local');
        Carbon::setTestNow('2026-12-28 12:00:00');

        $user = User::factory()->create(['retention_days' => 30]);
        $otherUser = User::factory()->create(['retention_days' => 90]);

        $session = WhatsappSession::factory()->for($user)->create();
        $chat = Chat::factory()->for($user)->for($session, 'whatsappSession')->tracked()->create();
        $oldMessage = Message::factory()->for($user)->for($chat)->create(['sent_at' => now()->subDays(31)]);
        $recentMessage = Message::factory()->for($user)->for($chat)->create(['sent_at' => now()->subDays(29)]);

        Storage::disk('local')->put('retention/old.pdf', 'old-file');
        $oldAttachment = Attachment::factory()->for($user)->for($oldMessage)->create([
            'path' => 'retention/old.pdf',
            'disk' => 'local',
        ]);
        $recentAttachment = Attachment::factory()->for($user)->for($recentMessage)->create();

        $oldLink = Link::query()->create([
            'user_id' => $user->id,
            'message_id' => $oldMessage->id,
            'url' => 'https://contoh.test/old',
            'is_suspicious' => false,
        ]);
        $oldTask = Task::factory()->for($user)->create([
            'message_id' => $oldMessage->id,
            'whatsapp_session_id' => $session->id,
            'created_at' => now()->subDays(31),
        ]);

        $otherSession = WhatsappSession::factory()->for($otherUser)->create();
        $otherChat = Chat::factory()->for($otherUser)->for($otherSession, 'whatsappSession')->tracked()->create();
        $otherOldMessage = Message::factory()->for($otherUser)->for($otherChat)->create(['sent_at' => now()->subDays(60)]);

        $this->artisan('app:purge-expired-user-data')->assertSuccessful();

        $this->assertDatabaseMissing('messages', ['id' => $oldMessage->id]);
        $this->assertDatabaseHas('messages', ['id' => $recentMessage->id]);
        $this->assertDatabaseMissing('attachments', ['id' => $oldAttachment->id]);
        $this->assertDatabaseHas('attachments', ['id' => $recentAttachment->id]);
        $this->assertDatabaseMissing('links', ['id' => $oldLink->id]);
        $this->assertDatabaseMissing('tasks', ['id' => $oldTask->id]);
        $this->assertDatabaseHas('messages', ['id' => $otherOldMessage->id]);
        Storage::disk('local')->assertMissing('retention/old.pdf');
    }

    public function test_null_retention_menyimpan_data_selamanya(): void
    {
        $user = User::factory()->create(['retention_days' => null]);
        $session = WhatsappSession::factory()->for($user)->create();
        $chat = Chat::factory()->for($user)->for($session, 'whatsappSession')->tracked()->create();
        $message = Message::factory()->for($user)->for($chat)->create(['sent_at' => now()->subYears(5)]);

        $this->artisan('app:purge-expired-user-data')->assertSuccessful();

        $this->assertDatabaseHas('messages', ['id' => $message->id]);
    }
}
