<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\Chat;
use App\Models\Message;
use App\Models\User;
use App\Models\WhatsappSession;
use App\Services\EmbeddingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BackfillAttachmentEmbeddingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_backfills_only_attachments_without_embeddings_in_batches(): void
    {
        Http::preventStrayRequests();
        Http::fake(['ollama:11434/api/embed' => Http::response([
            'embeddings' => [
                array_fill(0, EmbeddingService::DIMENSIONS, 0.25),
                array_fill(0, EmbeddingService::DIMENSIONS, 0.75),
            ],
        ])]);

        $user = User::factory()->create();
        $session = WhatsappSession::factory()->for($user)->create();
        $chat = Chat::factory()->for($user)->for($session, 'whatsappSession')->create();
        $firstMessage = Message::factory()->for($user)->for($chat)->create(['body' => 'Pesan pertama']);
        $secondMessage = Message::factory()->for($user)->for($chat)->create(['body' => 'Pesan kedua']);
        $first = Attachment::factory()->for($user)->for($firstMessage)->create(['filename' => 'Modul.pdf']);
        $second = Attachment::factory()->for($user)->for($secondMessage)->create(['filename' => 'Jadwal.pdf']);
        $alreadyIndexed = Attachment::factory()->for($user)->for($secondMessage)->create([
            'embedding' => array_fill(0, EmbeddingService::DIMENSIONS, 0.5),
        ]);

        $this->artisan('app:backfill-attachment-embeddings')->assertExitCode(0);

        $this->assertSame(0.25, $first->fresh()->embedding[0]);
        $this->assertSame(0.75, $second->fresh()->embedding[0]);
        $this->assertSame(0.5, $alreadyIndexed->fresh()->embedding[0]);
        Http::assertSent(fn ($request) => $request['input'] === [
            "Modul.pdf\nPesan pertama\n{$chat->name}",
            "Jadwal.pdf\nPesan kedua\n{$chat->name}",
        ]);
        Http::assertSentCount(1);
    }
}
