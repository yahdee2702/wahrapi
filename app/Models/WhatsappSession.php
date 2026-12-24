<?php

namespace App\Models;

use Illuminate\Support\Facades\Date;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @mixin Builder<WhatsappSession>
 */
#[Fillable(['user_id', 'session_name', 'display_name', 'status', 'waha_status', 'current_step', 'secret_hash', 'connected_phone', 'connected_at', 'disconnected_at', 'completed_at'])]
class WhatsappSession extends Model
{
    use HasFactory;

    /**
     * Cast atribut database ke tipe PHP agar siap dipakai di Blade dan service.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'connected_at' => 'datetime',
            'disconnected_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * Menandai sesi sebagai terhubung dan mencatat waktu koneksi.
     *
     * @param string|null $connectedPhone Nomor telepon WhatsApp yang terhubung (opsional, mempertahankan nilai lama jika kosong).
     * @return void
     */
    public function connect(?string $connectedPhone = null): void
    {
        $this->update([
            'connected_phone' => $connectedPhone ?: $this->connected_phone,
            'connected_at' => Date::now(),
            'status' => 'connected',
        ]);
    }

    /**
     * Memutus koneksi sesi jika saat ini berstatus terhubung.
     *
     * @return void
     */
    public function disconnect(): void
    {
        if (! $this->connected_at) {
            return;
        }

        $this->update([
            'connected_phone' => null,
            'connected_at' => null,
            'status' => 'disconnected',
        ]);
    }

    /**
     * Pengguna pemilik sesi.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Percakapan yang masuk lewat sesi ini, baik yang dilacak maupun belum.
     *
     * @return HasMany<Chat, $this>
     */
    public function chats(): HasMany
    {
        return $this->hasMany(Chat::class);
    }

    /**
     * Tugas yang ditandai dari sesi ini.
     *
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }
}
