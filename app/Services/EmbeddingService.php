<?php

namespace App\Services;

use Codewithkyrian\Transformers\Pipelines\Pipeline;
use Illuminate\Support\Facades\Cache;
use function Codewithkyrian\Transformers\Pipelines\pipeline;

/**
 * Service embedding teks memakai model Xenova/multilingual-e5-small
 * (384 dimensi, cocok untuk pencarian kata kunci + semantik).
 */
class EmbeddingService
{
    public const MODEL = 'Xenova/multilingual-e5-small';

    /** Dimensi keluaran embedding model. */
    public const DIMENSIONS = 384;

    protected ?Pipeline $pipeline = null;

    /**
     * Muat pipeline feature-extraction sekali per proses worker.
     */
    public function pipeline(): Pipeline
    {
        return $this->pipeline ??= Cache::rememberForever(
            'transformers-pipeline-e5-small',
            fn () => pipeline(
                task: 'feature-extraction',
                modelName: self::MODEL,
            ),
        );
    }

    /**
     * Embed satu teks. Teks pendek diberi prefiks "query: " untuk
     * pencarian; teks panjang/dokumen diberi "passage: " saat disimpan.
     *
     * @return list<float> Vektor 384 dimensi.
     */
    public function embed(string $text, string $prefix = 'query'): array
    {
        $text = trim($text);

        if ($text === '') {
            return array_fill(0, self::DIMENSIONS, 0.0);
        }

        $output = $this->pipeline()("{$prefix}: {$text}", ['pooling' => 'mean']);

        return $this->flatten($output);
    }

    /**
     * Embed banyak teks sekaligus untuk disimpan sebagai passage.
     *
     * @param  list<string>  $texts
     * @return list<list<float>>
     */
    public function embedMany(array $texts, string $prefix = 'passage'): array
    {
        return array_map(fn (string $text) => $this->embed($text, $prefix), $texts);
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
     * Ratakan hasil tensor nested pipeline menjadi vektor float.
     *
     * @return list<float>
     */
    protected function flatten(mixed $output): array
    {
        $values = [];

        $walk = function (mixed $node) use (&$walk, &$values): void {
            if (is_array($node)) {
                foreach ($node as $item) {
                    $walk($item);
                }

                return;
            }

            if (is_numeric($node)) {
                $values[] = (float) $node;
            }
        };

        $walk($output);

        return $values;
    }
}
