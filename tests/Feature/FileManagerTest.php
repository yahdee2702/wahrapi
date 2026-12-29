<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\Chat;
use App\Models\Message;
use App\Models\User;
use App\Services\EmbeddingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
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

    public function test_semantic_search_ranks_only_own_indexed_files_and_respects_filters(): void
    {
        Http::preventStrayRequests();
        Http::fake(['ollama:11434/api/embed' => Http::response([
            'embeddings' => [array_replace(array_fill(0, EmbeddingService::DIMENSIONS, 0), [0 => 1])],
        ])]);

        $matching = $this->createAttachment($this->chat, 'Diagram.pdf', 'application/pdf');
        $matching->update(['embedding' => array_replace(array_fill(0, EmbeddingService::DIMENSIONS, 0), [0 => 1])]);
        $unrelated = $this->createAttachment($this->chat, 'Catatan.pdf', 'application/pdf');
        $unrelated->update(['embedding' => array_replace(array_fill(0, EmbeddingService::DIMENSIONS, 0), [1 => 1])]);
        $this->createAttachment($this->chat, 'TanpaIndeks.pdf', 'application/pdf');
        $otherChat = $this->createChat(User::factory()->create(), 'Milik Orang Lain');
        $other = $this->createAttachment($otherChat, 'Rahasia.pdf', 'application/pdf');
        $other->update(['embedding' => array_replace(array_fill(0, EmbeddingService::DIMENSIONS, 0), [0 => 1])]);

        Livewire::actingAs($this->user)
            ->test('livewire.file-manager')
            ->set('search', 'relasi basis data')
            ->call('setSearchMode', 'semantic')
            ->assertSee('Diagram.pdf')
            ->assertDontSee('Catatan.pdf')
            ->assertDontSee('TanpaIndeks.pdf')
            ->assertDontSee('Rahasia.pdf')
            ->call('setType', 'image')
            ->assertDontSee('Diagram.pdf');

        Http::assertSent(fn ($request) => $request['input'] === ['relasi basis data']);
    }

    public function test_semantic_search_keeps_session_filter_and_page_selection_isolation(): void
    {
        Http::preventStrayRequests();
        Http::fake(['ollama:11434/api/embed' => Http::response([
            'embeddings' => [array_replace(array_fill(0, EmbeddingService::DIMENSIONS, 0), [0 => 1])],
        ])]);
        $vector = array_replace(array_fill(0, EmbeddingService::DIMENSIONS, 0), [0 => 1]);
        $first = $this->createAttachment($this->chat, 'Satu.pdf', 'application/pdf', 'isi');
        $first->update(['embedding' => $vector]);
        $otherChat = $this->createChat($this->user, 'Kuliah Kedua');
        $second = $this->createAttachment($otherChat, 'Dua.pdf', 'application/pdf', 'isi');
        $second->update(['embedding' => $vector]);

        Livewire::actingAs($this->user)
            ->test('livewire.file-manager')
            ->set('search', 'konsep database')
            ->call('setSearchMode', 'semantic')
            ->assertSee('Satu.pdf')
            ->assertSee('Dua.pdf')
            ->call('toggleSelectAll')
            ->set('session', (string) $otherChat->whatsapp_session_id)
            ->assertSee('Dua.pdf')
            ->assertDontSee('Satu.pdf')
            ->assertSet('selected', []);

        Http::assertSentCount(3);
    }

    public function test_semantic_search_falls_back_to_keyword_when_ollama_is_unavailable(): void
    {
        Http::preventStrayRequests();
        Http::fake(['ollama:11434/api/embed' => Http::response(['error' => 'unavailable'], 503)]);
        $this->createAttachment($this->chat, 'Algoritma.pdf', 'application/pdf');

        Livewire::actingAs($this->user)
            ->test('livewire.file-manager')
            ->set('search', 'Algoritma')
            ->call('setSearchMode', 'semantic')
            ->assertSee('Algoritma.pdf')
            ->assertSet('semanticSearchUnavailable', true)
            ->assertSee('Pencarian semantik belum tersedia');

        Http::assertSentCount(1);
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

    private function createMessage(Chat $chat, ?string $body = null): Message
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
