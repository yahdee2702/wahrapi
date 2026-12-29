<?php

namespace Tests\Feature;

use App\Services\EmbeddingService;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use UnexpectedValueException;

class EmbeddingServiceTest extends TestCase
{
    public function test_embed_returns_ollama_vector_without_e5_prefix(): void
    {
        Http::preventStrayRequests();
        Http::fake(['ollama:11434/api/embed' => Http::response([
            'embeddings' => [array_fill(0, EmbeddingService::DIMENSIONS, 0.5)],
        ])]);

        $vector = app(EmbeddingService::class)->embed('Tugas kuliah');

        $this->assertSame(768, count($vector));
        $this->assertSame(0.5, $vector[0]);
        Http::assertSent(fn ($request) => $request->url() === 'http://ollama:11434/api/embed'
            && $request['model'] === 'paraphrase-multilingual'
            && $request['input'] === ['Tugas kuliah']);
    }

    public function test_embed_many_sends_one_batch_request_and_preserves_order(): void
    {
        Http::preventStrayRequests();
        Http::fake(['ollama:11434/api/embed' => Http::response([
            'embeddings' => [array_fill(0, EmbeddingService::DIMENSIONS, 1), array_fill(0, EmbeddingService::DIMENSIONS, 2)],
        ])]);

        $vectors = app(EmbeddingService::class)->embedMany(['Satu', 'Dua']);

        $this->assertSame(1.0, $vectors[0][0]);
        $this->assertSame(2.0, $vectors[1][0]);
        Http::assertSent(fn ($request) => $request['input'] === ['Satu', 'Dua']);
        Http::assertSentCount(1);
    }

    public function test_empty_input_does_not_call_ollama(): void
    {
        Http::preventStrayRequests();

        $vector = app(EmbeddingService::class)->embed('  ');
        $batch = app(EmbeddingService::class)->embedMany([]);

        $this->assertSame(array_fill(0, EmbeddingService::DIMENSIONS, 0.0), $vector);
        $this->assertSame([], $batch);
        Http::assertNothingSent();
    }

    public function test_rejects_embeddings_with_wrong_dimensions(): void
    {
        Http::preventStrayRequests();
        Http::fake(['ollama:11434/api/embed' => Http::response([
            'embeddings' => [[0.1, 0.2]],
        ])]);

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('2 dimensions; expected 768');

        app(EmbeddingService::class)->embed('Tugas kuliah');
    }

    public function test_throws_on_ollama_http_error(): void
    {
        Http::preventStrayRequests();
        Http::fake(['ollama:11434/api/embed' => Http::response(['error' => 'model not found'], 404)]);

        $this->expectException(RequestException::class);

        app(EmbeddingService::class)->embed('Tugas kuliah');
    }
}
