<?php

namespace App\Console\Commands;

use App\Models\Attachment;
use App\Models\Link;
use App\Models\Message;
use App\Models\Task;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

#[Signature('app:purge-expired-user-data')]
#[Description('Hapus pesan, lampiran, tautan, dan tugas yang melewati retensi pengguna.')]
class PurgeExpiredUserData extends Command
{
    public function handle(): int
    {
        $deleted = [
            'messages' => 0,
            'attachments' => 0,
            'links' => 0,
            'tasks' => 0,
            'files' => 0,
        ];

        User::query()
            ->whereNotNull('retention_days')
            ->where('retention_days', '>', 0)
            ->orderBy('id')
            ->eachById(function (User $user) use (&$deleted): void {
                $cutoff = now()->subDays($user->retention_days);

                Attachment::query()
                    ->where('user_id', $user->id)
                    ->whereHas('message', fn (Builder $query) => $query->where('sent_at', '<', $cutoff))
                    ->orderBy('id')
                    ->chunkById(200, function ($attachments) use (&$deleted): void {
                        foreach ($attachments as $attachment) {
                            if (filled($attachment->path)) {
                                $disk = Storage::disk($attachment->disk ?: 'local');
                                if ($disk->exists($attachment->path)) {
                                    if (! $disk->delete($attachment->path)) {
                                        throw new \RuntimeException('Gagal menghapus file lampiran yang kedaluwarsa.');
                                    }

                                    $deleted['files']++;
                                }
                            }

                            $attachment->delete();
                            $deleted['attachments']++;
                        }
                    });

                $deleted['links'] += Link::query()
                    ->where('user_id', $user->id)
                    ->whereHas('message', fn (Builder $query) => $query->where('sent_at', '<', $cutoff))
                    ->delete();

                $deleted['tasks'] += Task::query()
                    ->where('user_id', $user->id)
                    ->where(function (Builder $query) use ($cutoff): void {
                        $query->where('created_at', '<', $cutoff)
                            ->orWhereHas('message', fn (Builder $messageQuery) => $messageQuery->where('sent_at', '<', $cutoff));
                    })
                    ->delete();

                $deleted['messages'] += Message::query()
                    ->where('user_id', $user->id)
                    ->where('sent_at', '<', $cutoff)
                    ->delete();
            });

        $this->info(sprintf(
            'Retensi selesai: %d pesan, %d lampiran, %d tautan, %d tugas, %d file fisik dihapus.',
            $deleted['messages'],
            $deleted['attachments'],
            $deleted['links'],
            $deleted['tasks'],
            $deleted['files'],
        ));

        return self::SUCCESS;
    }
}
