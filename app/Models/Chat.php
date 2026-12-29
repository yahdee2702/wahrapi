<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @mixin Builder<Chat>
 */
#[Fillable(['user_id', 'whatsapp_session_id', 'whatsapp_id', 'name', 'type', 'priority', 'is_tracked'])]
class Chat extends Model
{
    use HasFactory;

    /**
     * Cast atribut database ke tipe PHP agar siap dipakai di Blade dan Livewire.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_tracked' => 'boolean'];
    }

    /**
     * Batasi chat hanya yang dilacak pengguna, jadi hanya pesannya yang disimpan.
     *
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    #[Scope]
    protected function tracked(Builder $query): Builder
    {
        return $query->where('is_tracked', true);
        // ->where('priority', '>=', 0);
    }

    /**
     * Pemilik chat.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Sesi WAHA yang mengirim chat ini.
     *
     * @return BelongsTo<WhatsappSession, $this>
     */
    public function whatsappSession(): BelongsTo
    {
        return $this->belongsTo(WhatsappSession::class);
    }

    /**
     * Pesan di chat ini.
     *
     * @return HasMany<Message, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }
}
