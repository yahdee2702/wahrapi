<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\Message;

/**
 * Deteksi apakah sebuah pesan berisi tugas (deadline), berdasarkan
 * isi pesan, nama + tipe file, dan pesan sekitar lampiran pada hari yang sama.
 *
 * Strategi dua tahap:
 * 1. Heuristik kata kunci Indonesia (murah, jalan tanpa model).
 * 2. Semantik via EmbeddingService (Xenova/multilingual-e5-small) bila tersedia.
 */
class TaskDetectionService
{
    /** Kata kunci eksplisit penanda tugas. */
    public const KEYWORD_MARKERS = [
        'dikumpul', 'dikumpulin', 'dikumpulkan', 'deadline', 'deadline',
        'tugas', 'pengumpulan', 'kumpul', 'kumpulka', 'submit', 'due',
        'due date', 'date', 'batas', 'limit', 'terakhir', 'sebelum',
    ];

    /** Ambang kemiripan semantik dianggap tugas. */
    public const SEMANTIC_THRESHOLD = 0.55;

    public function __construct(private EmbeddingService $embeddings) {}

    /**
     * Putuskan apakah pesan (bersama konteksnya) berisi tugas.
     *
     * @param  Message  $message  Pesan yang diperiksa.
     * @param  list<Attachment>  $attachments  Lampiran pada pesan itu.
     * @param  list<Message>  $context  Pesan sebelum/sesudah pada hari yang sama (maks ±5).
     * @return array{isTask: bool, score: float, reason: string}
     */
    public function detect(Message $message, array $attachments = [], array $context = []): array
    {
        // Skor dihitung dari pesan itu sendiri dulu (isi + lampiran),
        // baru konteks dipakai sebagai penguat — bukan pencampur teks.
        $primaryText = $this->combineText($message, $attachments, []);

        $keywordScore = $this->keywordScore($primaryText);

        if ($keywordScore > 0) {
            return [
                'isTask' => true,
                'score' => min(1.0, $keywordScore),
                'reason' => 'Kata kunci tugas ditemukan pada pesan atau lampiran.',
            ];
        }

        $semanticScore = $this->semanticScore($primaryText);

        if ($semanticScore >= self::SEMANTIC_THRESHOLD) {
            return [
                'isTask' => true,
                'score' => $semanticScore,
                'reason' => 'Kemiripan semantik dengan pesan tugas tinggi.',
            ];
        }

        // Konteks hanya menambah sedikit kepercayaan bila pesan utama nyaris tugas.
        if ($semanticScore >= self::SEMANTIC_THRESHOLD - 0.1 && $this->contextHasTaskSignal($context)) {
            return [
                'isTask' => true,
                'score' => $semanticScore + 0.1,
                'reason' => 'Pesan mendekati tugas dan konteks sekitarnya berisi tugas.',
            ];
        }

        return [
            'isTask' => false,
            'score' => $semanticScore,
            'reason' => 'Tidak ada penanda tugas pada pesan atau lampirannya.',
        ];
    }

    /**
     * Judul tugas ringkas dari pesan: potong kalimat pertama, maks 80 karakter.
     *
     * @param  list<Attachment>  $attachments
     */
    public function suggestTitle(Message $message, array $attachments = []): string
    {
        $source = (string) ($message->body ?: ($attachments[0]->filename ?? 'Tugas'));

        $title = str($source)->before('.')->trim()->limit(80);

        return $title->isNotEmpty() ? $title->toString() : 'Tugas baru';
    }

    /**
     * Gabungkan isi pesan, nama+tipe file, dan pesan konteks menjadi satu teks.
     *
     * @param  list<Attachment>  $attachments
     * @param  list<Message>  $context
     */
    protected function combineText(Message $message, array $attachments, array $context): string
    {
        $parts = [];

        foreach ($context as $contextMessage) {
            if ($contextMessage->body) {
                $parts[] = $contextMessage->body;
            }
        }

        if ($message->body) {
            $parts[] = $message->body;
        }

        foreach ($attachments as $attachment) {
            $parts[] = $attachment->filename.' '.$this->mimeLabel($attachment->mime_type);
        }

        return implode("\n", $parts);
    }

    /**
     * Skor heuristik dari kata kunci: jumlah marker / jumlah kata, diperkuat
     * kehadiran lebih dari satu marker.
     */
    protected function keywordScore(string $text): float
    {
        $lower = mb_strtolower($text);
        $found = 0;

        foreach (self::KEYWORD_MARKERS as $marker) {
            if (str_contains($lower, $marker)) {
                $found++;
            }
        }

        if ($found === 0) {
            return 0.0;
        }

        $wordCount = max(1, str_word_count($lower));
        $base = $found / $wordCount;

        return $found >= 2 ? min(1.0, $base + 0.4) : $base + 0.2;
    }

    /**
     * Konteks dianggap berisi sinyal tugas bila minimal satu pesan konteks
     * mengandung kata kunci tugas (tidak dicampur ke teks utama).
     *
     * @param  list<Message>  $context
     */
    protected function contextHasTaskSignal(array $context): bool
    {
        foreach ($context as $contextMessage) {
            if ($this->keywordScore((string) $contextMessage->body) > 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Skor semantik: kemiripan cos dengan kalimat contoh berisi tugas.
     */
    protected function semanticScore(string $text): float
    {
        try {
            $examples = [
                'Tugas dikumpulkan Jumat ini jangan telat',
                'Deadline pengumpulan laporan project minggu depan',
                'Tolong kerjakan soal ini sebelum kelas berikutnya',
            ];

            $exampleVectors = $this->embeddings->embedMany($examples, 'passage');
            $queryVector = $this->embeddings->embed($text, 'query');

            $best = 0.0;

            foreach ($exampleVectors as $vector) {
                $best = max($best, $this->embeddings->cosineSimilarity($queryVector, $vector));
            }

            return $best;
        } catch (\Throwable) {
            // Model belum terunduh / lingkungan tanpa ONNX: fallback ke heuristik saja.
            return 0.0;
        }
    }

    protected function mimeLabel(?string $mime): string
    {
        return match (true) {
            $mime === null => 'file',
            str_starts_with($mime, 'image/') => 'gambar',
            str_starts_with($mime, 'application/pdf') => 'dokumen PDF',
            str_contains($mime, 'word') => 'dokumen Word',
            str_contains($mime, 'excel') || str_contains($mime, 'spreadsheet') => 'dokumen Excel',
            str_contains($mime, 'powerpoint') || str_contains($mime, 'presentation') => 'dokumen PowerPoint',
            str_starts_with($mime, 'video/') => 'video',
            str_starts_with($mime, 'audio/') => 'audio',
            default => 'file',
        };
    }
}
