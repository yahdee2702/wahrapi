<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * @mixin Builder<User>
 */
#[Fillable(['name', 'phone', 'retention_days', 'auto_download_media', 'auto_detect_tasks', 'notify_session_disconnected'])]
#[Hidden(['remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'retention_days' => 'integer',
            'auto_download_media' => 'boolean',
            'auto_detect_tasks' => 'boolean',
            'notify_session_disconnected' => 'boolean',
        ];
    }

    /**
     * Session WhatsApp milik pengguna; satu pengguna bisa menghubungkan lebih dari satu nomor.
     *
     * @return HasMany<WhatsappSession, $this>
     */
    public function whatsappSessions(): HasMany
    {
        return $this->hasMany(WhatsappSession::class);
    }

    /**
     * Percakapan yang terlihat oleh pengguna, dari semua session-nya.
     *
     * @return HasMany<Chat, $this>
     */
    public function chats(): HasMany
    {
        return $this->hasMany(Chat::class);
    }

    /**
     * Pesan dari semua chat yang dilacak pengguna.
     *
     * @return HasMany<Message, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /**
     * File yang terunduh dari chat pengguna.
     *
     * @return HasMany<Attachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class);
    }

    /**
     * Tugas (deadline) milik pengguna, baik terdeteksi otomatis maupun dibuat manual.
     *
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }
}
