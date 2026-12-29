<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\AsVector;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @mixin Builder<Task>
 */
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
    'embedding',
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

    /**
     * Cast atribut database ke tipe PHP agar siap dipakai di Blade dan Livewire.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'completed_at' => 'datetime',
            'from_lecturer' => 'boolean',
            'position' => 'integer',
            'embedding' => AsVector::class,
        ];
    }

    /**
     * Pemilik tugas.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Pesan yang jadi sumber tugas; null untuk tugas yang dibuat manual.
     *
     * @return BelongsTo<Message, $this>
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    /**
     * Sesi WAHA saat tugas dibuat.
     *
     * @return BelongsTo<WhatsappSession, $this>
     */
    public function whatsappSession(): BelongsTo
    {
        return $this->belongsTo(WhatsappSession::class);
    }

    /**
     * Petakan status tugas apa pun (termasuk `detected`) ke kunci kolom Kanban.
     *
     * Status di luar `KANBAN_COLUMNS` dianggap `todo` supaya kartu tetap punya kolom.
     *
     * @return string Salah satu kunci di `self::KANBAN_COLUMNS`.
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

    /**
     * Cek apakah tugas hasil deteksi otomatis yang belum dikonfirmasi pengguna.
     */
    public function isDetected(): bool
    {
        return $this->status === self::STATUS_DETECTED;
    }

    /**
     * Cek apakah deadline sudah lewat pada tugas yang belum selesai.
     */
    public function isOverdue(): bool
    {
        return $this->due_at !== null
            && $this->columnStatus() !== self::STATUS_DONE
            && $this->due_at->isPast();
    }

    /**
     * Ambil teks asal tugas dari `source_label` manual atau pesan WhatsApp terkait.
     *
     * Tanpa `source_label`, terbentuk teks seperti "Dari Dosen · Grup Kelas";
     * nama pengirim jatuh ke "Kontak" kalau `sender_name` kosong.
     *
     * @return string|null Null untuk tugas manual tanpa pesan sumber.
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
     * Format tanggal jatuh tempo atau tanggal selesai untuk ditampilkan dalam bahasa Indonesia.
     *
     * Tugas `done` memakai `completed_at` (atau `updated_at` sebagai cadangan),
     * sisanya memakai `due_at`.
     *
     * @return string|null Null kalau belum selesai dan `due_at` juga kosong.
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
     * Format teks banner deadline terdekat, mis. "Jumat, 23.59 · 2 hari lagi".
     *
     * Selisih hari dihitung dari awal hari, jadi deadline hari yang sama tetap
     * labeled "Hari ini" meski jamnya sudah lewat.
     *
     * @return string|null Null kalau `due_at` kosong.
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

    /**
     * Format tanggal-waktu berbahasa Indonesia: nama hari untuk rentang seminggu ke depan,
     * tanggal lengkap setelahnya.
     */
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
