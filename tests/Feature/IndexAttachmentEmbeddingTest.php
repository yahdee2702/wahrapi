<?php

namespace Tests\Feature;

use App\Jobs\IndexAttachmentEmbedding;
use App\Models\Attachment;
use App\Models\Chat;
use App\Models\Message;
use App\Models\User;
use App\Models\WhatsappSession;
use App\Services\EmbeddingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IndexAttachmentEmbeddingTest extends TestCase
{
    use RefreshDatabase;

    public function test_attachment_gets_indexed_with_filename_message_and_chat_text(): void
    {
        Http::preventStrayRequests();
        Http::fake(['ollama:11434/api/embed' => Http::response([
            'embeddings' => [array_fill(0, EmbeddingService::DIMENSIONS, 0.25)],
        ])]);

        $user = User::factory()->create();
        $session = WhatsappSession::factory()->for($user)->create();
        $chat = Chat::factory()->for($user)->for($session, 'whatsappSession')->create(['name' => 'Basis Data']);
        $message = Message::factory()->for($user)->for($chat)->create(['body' => 'Materi normalisasi']);
        $attachment = Attachment::factory()->for($user)->for($message)->create(['filename' => 'Modul.pdf']);

        (new IndexAttachmentEmbedding($attachment))->handle(app(EmbeddingService::class));

        $this->assertSame(array_fill(0, EmbeddingService::DIMENSIONS, 0.25), $attachment->fresh()->embedding);
        Http::assertSent(fn ($request) => $request['input'] === ['Modul.pdf'."\n".'Materi normalisasi'."\n".'Basis Data']);
        Http::assertSentCount(1);
    }

    public function test_existing_embedding_is_not_requested_again(): void
    {
        Http::preventStrayRequests();

        $user = User::factory()->create();
        $session = WhatsappSession::factory()->for($user)->create();
        $chat = Chat::factory()->for($user)->for($session, 'whatsappSession')->create();
        $message = Message::factory()->for($user)->for($chat)->create();
        $attachment = Attachment::factory()->for($user)->for($message)->create([
            'embedding' => array_fill(0, EmbeddingService::DIMENSIONS, 0.5),
        ]);

        (new IndexAttachmentEmbedding($attachment))->handle(app(EmbeddingService::class));

        Http::assertNothingSent();
    }
}
