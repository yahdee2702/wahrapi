<?php

namespace App\Console\Commands;

use App\Models\Attachment;
use App\Services\EmbeddingService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;

#[Signature('app:backfill-attachment-embeddings')]
#[Description('Buat embedding Ollama untuk lampiran yang belum terindeks.')]
class BackfillAttachmentEmbeddings extends Command
{
    public function handle(EmbeddingService $embeddings): int
    {
        $indexed = 0;

        Attachment::query()
            ->with(['message.chat'])
            ->whereNull('embedding')
            ->orderBy('id')
            ->chunkById(32, function (Collection $attachments) use ($embeddings, &$indexed): void {
                $vectors = $embeddings->embedMany($attachments->map(
                    fn (Attachment $attachment): string => implode("\n", array_filter([
                        $attachment->filename,
                        $attachment->message?->body,
                        $attachment->message?->chat?->name,
                    ])),
                )->all());

                foreach ($attachments->values() as $index => $attachment) {
                    $attachment->forceFill(['embedding' => $vectors[$index]])->save();
                    $indexed++;
                }
            });

        $this->info("Embedding selesai untuk {$indexed} lampiran.");

        return self::SUCCESS;
    }
}
