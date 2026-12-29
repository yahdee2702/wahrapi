<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use UnexpectedValueException;

/**
 * Service embedding teks melalui Ollama.
 */
class EmbeddingService
{
    public const MODEL = 'paraphrase-multilingual';

    /** Dimensi keluaran embedding model. */
    public const DIMENSIONS = 768;

    /**
     * Embed satu teks.
     *
     * @return list<float> Vektor 768 dimensi.
     */
    public function embed(string $text): array
    {
        $text = trim($text);

        if ($text === '') {
            return array_fill(0, self::DIMENSIONS, 0.0);
        }

        return $this->requestEmbeddings([$text])[0];
    }

    /**
     * Embed banyak teks sekaligus.
     *
     * @param  list<string>  $texts
     * @return list<list<float>>
     */
    public function embedMany(array $texts): array
    {
        if ($texts === []) {
            return [];
        }

        return $this->requestEmbeddings(array_map(trim(...), $texts));
    }

    /**
     * Kemiripan cos antara dua vektor (0–1).
     *
     * @param  list<float>  $a
     * @param  list<float>  $b
     */
    public function cosineSimilarity(array $a, array $b): float
    {
        $dot = 0.0;
        $normA = 0.0;
        $normB = 0.0;
        $length = min(count($a), count($b));

        for ($i = 0; $i < $length; $i++) {
            $dot += $a[$i] * $b[$i];
            $normA += $a[$i] ** 2;
            $normB += $b[$i] ** 2;
        }

        if ($normA === 0.0 || $normB === 0.0) {
            return 0.0;
        }

        return $dot / (sqrt($normA) * sqrt($normB));
    }

    /**
     * @param  list<string>  $inputs
     * @return list<list<float>>
     */
    protected function requestEmbeddings(array $inputs): array
    {
        $response = Http::connectTimeout(3)
            ->timeout((int) config('services.ollama.timeout', 60))
            ->post(rtrim((string) config('services.ollama.url'), '/').'/api/embed', [
                'model' => config('services.ollama.model', self::MODEL),
                'input' => $inputs,
            ])
            ->throw();

        $embeddings = $response->json('embeddings');

        if (! is_array($embeddings) || count($embeddings) !== count($inputs)) {
            throw new UnexpectedValueException('Ollama returned an invalid embedding response.');
        }

        foreach ($embeddings as $embedding) {
            if (! is_array($embedding) || count($embedding) !== self::DIMENSIONS) {
                throw new UnexpectedValueException(sprintf(
                    'Ollama returned an embedding with %d dimensions; expected %d for model %s.',
                    count($embedding),
                    self::DIMENSIONS,
                    (string) config('services.ollama.model', self::MODEL),
                ));
            }

            foreach ($embedding as $value) {
                if (! is_numeric($value)) {
                    throw new UnexpectedValueException('Ollama returned a non-numeric embedding value.');
                }
            }
        }

        return array_map(
            fn (array $embedding): array => array_map('floatval', array_values($embedding)),
            array_values($embeddings),
        );
    }
}
