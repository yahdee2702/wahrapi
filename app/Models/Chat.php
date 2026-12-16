<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'whatsapp_session_id', 'course_id', 'whatsapp_id', 'name', 'type', 'is_tracked'])]
class Chat extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['is_tracked' => 'boolean'];
    }

    #[Scope]
    protected function tracked(Builder $query): Builder
    {
        return $query->where('is_tracked', true);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function whatsappSession(): BelongsTo
    {
        return $this->belongsTo(WhatsappSession::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }
}
