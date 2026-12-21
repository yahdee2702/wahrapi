<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

#[Fillable([
    'user_id',
    'message_id',
    'whatsapp_session_id',
    'title',
    'course',
    'source_label',
    'from_lecturer',
    'due_at',
    'status',
    'position',
    'confirmed_at',
    'completed_at',
])]
class Task extends Model
{
    use HasFactory;

    public const STATUS_DETECTED = 'detected';

    public const STATUS_TODO = 'todo';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_DONE = 'done';

    /**
     * @var array<string, string>
     */
    public const KANBAN_COLUMNS = [
        self::STATUS_TODO => 'Belum dikerjakan',
        self::STATUS_IN_PROGRESS => 'Sedang dikerjakan',
        self::STATUS_DONE => 'Selesai',
    ];

    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'completed_at' => 'datetime',
            'from_lecturer' => 'boolean',
            'position' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    public function whatsappSession(): BelongsTo
    {
        return $this->belongsTo(WhatsappSession::class);
    }

    /**
     * Map any task status (including detected) into its Kanban column key.
     */
    public function columnStatus(): string
    {
        if ($this->status === self::STATUS_DETECTED) {
            return self::STATUS_TODO;
        }

        return array_key_exists($this->status, self::KANBAN_COLUMNS)
            ? $this->status
            : self::STATUS_TODO;
    }

    public function isDetected(): bool
    {
        return $this->status === self::STATUS_DETECTED;
    }

    public function isOverdue(): bool
    {
        return $this->due_at !== null
            && $this->columnStatus() !== self::STATUS_DONE
            && $this->due_at->isPast();
    }

    /**
     * Resolve origin text from manual source_label or linked WhatsApp message.
     */
    public function resolvedSourceLabel(): ?string
    {
        if (filled($this->source_label)) {
            return $this->source_label;
        }

        if (! $this->message) {
            return null;
        }

        $sender = $this->message->sender_name ?: 'Kontak';
        $chatName = $this->message->chat?->name;

        return $chatName
            ? "Dari {$sender} · {$chatName}"
            : "Dari {$sender}";
    }

    /**
     * Format the due date or completion date for display in Indonesian.
     */
    public function formattedScheduleLabel(): ?string
    {
        if ($this->columnStatus() === self::STATUS_DONE) {
            $doneDate = $this->completed_at ?? $this->updated_at;

            return $doneDate
                ? 'Selesai '.$doneDate->copy()->locale('id')->translatedFormat('j M')
                : 'Selesai';
        }

        if (! $this->due_at) {
            return null;
        }

        return $this->formatIndonesianDateTime($this->due_at);
    }

    /**
     * Format nearest-deadline banner text like "Jumat, 23.59 · 2 hari lagi".
     */
    public function formattedNearestDeadline(): ?string
    {
        if (! $this->due_at) {
            return null;
        }

        $dateText = $this->formatIndonesianDateTime($this->due_at);
        $now = now()->startOfDay();
        $dueDay = $this->due_at->copy()->startOfDay();
        $daysDiff = (int) $now->diffInDays($dueDay, false);

        $relative = match (true) {
            $daysDiff < 0 => 'Terlambat '.abs($daysDiff).' hari',
            $daysDiff === 0 => 'Hari ini',
            $daysDiff === 1 => 'Besok',
            default => $daysDiff.' hari lagi',
        };

        return "{$dateText} · {$relative}";
    }

    private function formatIndonesianDateTime(Carbon $date): string
    {
        $localized = $date->copy()->locale('id');
        $daysDiff = (int) now()->startOfDay()->diffInDays($date->copy()->startOfDay(), false);

        if ($daysDiff >= 0 && $daysDiff <= 6) {
            return $localized->translatedFormat('l, H.i');
        }

        return $localized->translatedFormat('j M, H.i');
    }
}
