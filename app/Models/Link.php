<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @mixin Builder<Attachment>
 */
#[Fillable(['user_id', 'message_id', 'url', 'is_suspicious'])]
class Link extends Model
{
    /**
     * Cast atribut database ke tipe PHP agar siap dipakai di Blade dan Livewire.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_suspicious' => 'boolean'];
    }

    /**
     * Pemilik link.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Pesan yang menjadi asal link.
     *
     * @return BelongsTo<Message, $this>
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }
}
