<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\Chat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;
use ZipArchive;

class FileManagerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Chat $chat;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');

        $this->user = User::factory()->create();
        $this->chat = $this->createChat($this->user, 'Basis Data A');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('file.index'))->assertRedirect(route('login'));
    }

    public function test_page_shows_only_files_of_the_logged_in_user(): void
    {
        $this->createAttachment($this->chat, 'Materi_P5.pdf', 'application/pdf');
        $otherChat = $this->createChat(User::factory()->create(), 'Grup Orang Lain');
        $this->createAttachment($otherChat, 'Rahasia.pdf', 'application/pdf');

        $this->actingAs($this->user)
            ->get(route('file.index'))
            ->assertOk()
            ->assertSee('Materi_P5.pdf')
            ->assertSee('Basis Data A')
            ->assertDontSee('Rahasia.pdf');
    }

    public function test_type_filter_and_search_narrow_the_list(): void
    {
        $this->createAttachment($this->chat, 'Materi_P5.pdf', 'application/pdf');
        $this->createAttachment($this->chat, 'ERD.png', 'image/png');
        $this->createAttachment($this->chat, 'Rekaman.mp4', 'video/mp4');

        Livewire::actingAs($this->user)
            ->test('livewire.file-manager')
            ->call('setType', 'image')
            ->assertSee('ERD.png')
            ->assertDontSee('Materi_P5.pdf')
            ->call('setType', 'other')
            ->assertSee('Rekaman.mp4')
            ->assertDontSee('ERD.png')
            ->call('setType', 'all')
            ->set('search', 'materi')
            ->assertSee('Materi_P5.pdf')
            ->assertDontSee('Rekaman.mp4');
    }

    public function test_link_filter_lists_links_from_messages(): void
    {
        $this->createMessage($this->chat, 'Kelas pengganti di https://meet.google.com/abc-defg-hij');
        $this->createMessage($this->chat, 'Tanpa tautan');

        Livewire::actingAs($this->user)
            ->test('livewire.file-manager')
            ->assertSee('1 link')
            ->call('setType', 'link')
            ->assertSee('https://meet.google.com/abc-defg-hij')
            ->assertDontSee('Tanpa tautan');
    }

    public function test_account_filter_limits_files_to_one_session(): void
    {
        $this->createAttachment($this->chat, 'Materi_P5.pdf', 'application/pdf');
        $kampusChat = $this->createChat($this->user, 'Kelompok TA');
        $this->createAttachment($kampusChat, 'Tugas_3.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

        Livewire::actingAs($this->user)
            ->test('livewire.file-manager')
            ->set('session', (string) $kampusChat->whatsapp_session_id)
            ->assertSee('Tugas_3.docx')
            ->assertDontSee('Materi_P5.pdf');
    }

    public function test_user_can_download_own_file_but_not_others(): void
    {
        $own = $this->createAttachment($this->chat, 'Materi_P5.pdf', 'application/pdf', 'isi materi');
        $other = $this->createAttachment(
            $this->createChat(User::factory()->create(), 'Grup Lain'),
            'Rahasia.pdf',
            'application/pdf',
            'rahasia',
        );

        $this->actingAs($this->user)->get(route('file.download', $own))
            ->assertOk()
            ->assertDownload('Materi_P5.pdf');

        $this->actingAs($this->user)->get(route('file.download', $other))->assertNotFound();
        $this->actingAs($this->user)->get(route('file.show', $other))->assertNotFound();
    }

    public function test_zip_contains_only_selected_own_files(): void
    {
        $first = $this->createAttachment($this->chat, 'Materi.pdf', 'application/pdf', 'satu');
        $second = $this->createAttachment($this->chat, 'Materi.pdf', 'application/pdf', 'dua');
        $other = $this->createAttachment(
            $this->createChat(User::factory()->create(), 'Grup Lain'),
            'Rahasia.pdf',
            'application/pdf',
            'rahasia',
        );

        $response = $this->actingAs($this->user)
            ->post(route('file.zip'), ['ids' => [$first->id, $second->id, $other->id]])
            ->assertOk();

        $zip = new ZipArchive;
        $zip->open($response->baseResponse->getFile()->getPathname());
        $names = collect(range(0, $zip->numFiles - 1))->map(fn (int $index) => $zip->getNameIndex($index))->sort()->values()->all();
        $zip->close();

        $this->assertSame(['Materi (1).pdf', 'Materi.pdf'], $names);
    }

    private function createChat(User $user, string $name): Chat
    {
        $session = $user->whatsappSessions()->create([
            'session_name' => 'sesi-'.uniqid(),
            'display_name' => 'Akun '.$name,
            'status' => 'connected',
            'secret_hash' => 'secret',
            'completed_at' => now(),
        ]);

        return $user->chats()->create([
            'whatsapp_session_id' => $session->id,
            'whatsapp_id' => uniqid().'@g.us',
            'name' => $name,
            'type' => 'group',
            'is_tracked' => true,
        ]);
    }

    private function createMessage(Chat $chat, ?string $body = null): \App\Models\Message
    {
        return $chat->messages()->create([
            'user_id' => $chat->user_id,
            'whatsapp_id' => uniqid(),
            'sender_id' => 'pengirim@c.us',
            'body' => $body,
            'sent_at' => now(),
        ]);
    }

    private function createAttachment(Chat $chat, string $filename, string $mimeType, ?string $content = null): Attachment
    {
        $path = null;
        if ($content !== null) {
            $path = 'attachments/'.uniqid().'/'.$filename;
            Storage::disk('local')->put($path, $content);
        }

        return $this->createMessage($chat)->attachments()->create([
            'user_id' => $chat->user_id,
            'filename' => $filename,
            'mime_type' => $mimeType,
            'size' => 2048,
            'path' => $path,
        ]);
    }
}
