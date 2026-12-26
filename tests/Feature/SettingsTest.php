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
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('pengaturan.index'))->assertRedirect(route('login'));
    }

    public function test_authenticated_user_sees_only_their_own_settings_and_sessions(): void
    {
        $user = User::factory()->create([
            'name' => 'Rayindarari Damba',
            'phone' => '6281234567890',
        ]);
        $otherUser = User::factory()->create([
            'name' => 'Pengguna Lain',
            'phone' => '6289999999999',
        ]);

        WhatsappSession::factory()->for($user)->create([
            'display_name' => 'Sesi Kuliah Damba',
            'status' => 'connected',
        ]);

        WhatsappSession::factory()->for($otherUser)->create([
            'display_name' => 'Sesi Rahasia Lain',
            'status' => 'connected',
        ]);

        $this->actingAs($user)
            ->get(route('pengaturan.index'))
            ->assertOk()
            ->assertSee('Pengaturan')
            ->assertSee('Rayindarari Damba')
            ->assertSee('+62 81234567890')
            ->assertSee('Sesi Kuliah Damba')
            ->assertDontSee('Sesi Rahasia Lain');
    }

    public function test_user_can_update_profile_name_and_validates_max_length(): void
    {
        $user = User::factory()->create(['name' => 'Nama Awal']);

        Livewire::actingAs($user)
            ->test('livewire.settings-page')
            ->set('name', str_repeat('a', 101))
            ->call('saveProfile')
            ->assertHasErrors(['name']);

        Livewire::actingAs($user)
            ->test('livewire.settings-page')
            ->set('name', 'Rayindarari Damba Bijaksana')
            ->call('saveProfile')
            ->assertHasNoErrors()
            ->assertSet('toastMessage', 'Profil berhasil diperbarui.');

        $this->assertSame('Rayindarari Damba Bijaksana', $user->fresh()->name);
    }

    public function test_user_can_update_preferences_and_forever_retention_stores_null(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test('livewire.settings-page')
            ->set('retentionDays', '30')
            ->set('autoDownloadMedia', false)
            ->set('autoDetectTasks', false)
            ->set('notifySessionDisconnected', true)
            ->call('savePreferences')
            ->assertHasNoErrors()
            ->assertSet('toastMessage', 'Preferensi berhasil disimpan.');

        $user->refresh();
        $this->assertSame(30, $user->retention_days);
        $this->assertFalse($user->auto_download_media);
        $this->assertFalse($user->auto_detect_tasks);
        $this->assertTrue($user->notify_session_disconnected);

        Livewire::actingAs($user)
            ->test('livewire.settings-page')
            ->set('retentionDays', 'forever')
            ->call('savePreferences')
            ->assertHasNoErrors();

        $this->assertNull($user->fresh()->retention_days);
    }

    public function test_user_can_clear_only_their_own_data_and_files(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $session = WhatsappSession::factory()->for($user)->create();
        $chat = Chat::factory()->for($user)->for($session, 'whatsappSession')->create(['is_tracked' => true]);
        $message = Message::factory()->for($user)->for($chat)->create();
        Storage::disk('local')->put('attachments/user-file.pdf', 'dummy');
        Attachment::factory()->for($user)->for($message)->create([
            'disk' => 'local',
            'path' => 'attachments/user-file.pdf',
            'size' => 1024,
        ]);
        Link::query()->create([
            'user_id' => $user->id,
            'message_id' => $message->id,
            'url' => 'https://contoh.ac.id/materi',
            'is_suspicious' => false,
        ]);
        Task::factory()->for($user)->create([
            'message_id' => $message->id,
            'whatsapp_session_id' => $session->id,
        ]);

        $otherSession = WhatsappSession::factory()->for($otherUser)->create();
        $otherChat = Chat::factory()->for($otherUser)->for($otherSession, 'whatsappSession')->create(['is_tracked' => true]);
        $otherMessage = Message::factory()->for($otherUser)->for($otherChat)->create();
        Storage::disk('local')->put('attachments/other-file.pdf', 'dummy-other');
        Attachment::factory()->for($otherUser)->for($otherMessage)->create([
            'disk' => 'local',
            'path' => 'attachments/other-file.pdf',
            'size' => 2048,
        ]);
        Task::factory()->for($otherUser)->create([
            'message_id' => $otherMessage->id,
            'whatsapp_session_id' => $otherSession->id,
        ]);

        Livewire::actingAs($user)
            ->test('livewire.settings-page')
            ->call('clearUserData')
            ->assertDispatched('close-modal')
            ->assertSet('toastMessage', 'Semua riwayat chat, file, dan tugas Anda berhasil dibersihkan.');

        Storage::disk('local')->assertMissing('attachments/user-file.pdf');
        Storage::disk('local')->assertExists('attachments/other-file.pdf');

        $this->assertDatabaseHas('users', ['id' => $user->id]);
        $this->assertDatabaseHas('whatsapp_sessions', ['id' => $session->id]);
        $this->assertDatabaseMissing('chats', ['id' => $chat->id]);
        $this->assertDatabaseMissing('messages', ['id' => $message->id]);
        $this->assertDatabaseMissing('attachments', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('links', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('tasks', ['user_id' => $user->id]);

        $this->assertDatabaseHas('chats', ['id' => $otherChat->id]);
        $this->assertDatabaseHas('messages', ['id' => $otherMessage->id]);
        $this->assertDatabaseHas('attachments', ['user_id' => $otherUser->id]);
        $this->assertDatabaseHas('tasks', ['user_id' => $otherUser->id]);
    }

    public function test_user_must_confirm_hapus_before_deleting_account(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $session = WhatsappSession::factory()->for($user)->create();
        $chat = Chat::factory()->for($user)->for($session, 'whatsappSession')->create();
        $message = Message::factory()->for($user)->for($chat)->create();
        Storage::disk('local')->put('attachments/delete-me.pdf', 'dummy');
        Attachment::factory()->for($user)->for($message)->create([
            'disk' => 'local',
            'path' => 'attachments/delete-me.pdf',
        ]);

        Livewire::actingAs($user)
            ->test('livewire.settings-page')
            ->set('deleteConfirmation', 'SALAH')
            ->call('deleteAccount')
            ->assertHasErrors(['deleteConfirmation']);

        $this->assertDatabaseHas('users', ['id' => $user->id]);
        Storage::disk('local')->assertExists('attachments/delete-me.pdf');

        Livewire::actingAs($user)
            ->test('livewire.settings-page')
            ->set('deleteConfirmation', 'HAPUS')
            ->call('deleteAccount')
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('whatsapp_sessions', ['id' => $session->id]);
        Storage::disk('local')->assertMissing('attachments/delete-me.pdf');
    }
}
