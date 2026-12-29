<?php

namespace App\Jobs;

use App\Models\Attachment;
use App\Services\EmbeddingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class IndexAttachmentEmbedding implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 30;

    public int $timeout = 75;

    public function __construct(public Attachment $attachment) {}

    public function handle(EmbeddingService $embeddings): void
    {
        $attachment = Attachment::query()
            ->with(['message.chat'])
            ->whereKey($this->attachment->getKey())
            ->whereNull('embedding')
            ->first();

        if (! $attachment) {
            return;
        }

        $attachment->forceFill([
            'embedding' => $embeddings->embed(implode("\n", array_filter([
                $attachment->filename,
                $attachment->message?->body,
                $attachment->message?->chat?->name,
            ]))),
        ])->save();
    }
}
