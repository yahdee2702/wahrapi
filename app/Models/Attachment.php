<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\AsVector;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @mixin Builder<Attachment>
 */
#[Fillable(['user_id', 'message_id', 'filename', 'mime_type', 'size', 'disk', 'path', 'is_starred', 'embedding'])]
class Attachment extends Model
{
    use HasFactory;

    /**
     * MIME type yang dihitung sebagai dokumen di halaman File.
     *
     * @var list<string>
     */
    public const DOCUMENT_MIME_TYPES = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.ms-powerpoint',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'application/vnd.oasis.opendocument.text',
        'application/vnd.oasis.opendocument.spreadsheet',
        'application/vnd.oasis.opendocument.presentation',
        'application/rtf',
        'text/plain',
        'text/csv',
    ];

    /**
     * Cast atribut database ke tipe PHP agar siap dipakai di Blade dan Livewire.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_starred' => 'boolean',
            'embedding' => AsVector::class,
        ];
    }

    /**
     * Membatasi lampiran ke satu jenis: document, image, atau other.
     *
     * Nilai lain di luar ketiganya dikembalikan apa adanya tanpa filter.
     *
     * @param  Builder<$this>  $query
     * @param  'document'|'image'|'other'|string  $type  Jenis lampiran untuk filter tab File.
     * @return Builder<$this>
     */
    #[Scope]
    protected function ofType(Builder $query, string $type): Builder
    {
        $column = $query->qualifyColumn('mime_type');

        return match ($type) {
            'document' => $query->whereIn($column, self::DOCUMENT_MIME_TYPES),
            'image' => $query->where($column, 'like', 'image/%'),
            'other' => $query->where(fn (Builder $query) => $query
                ->whereNull($column)
                ->orWhere(fn (Builder $query) => $query
                    ->whereNotIn($column, self::DOCUMENT_MIME_TYPES)
                    ->where($column, 'not like', 'image/%'))),
            default => $query,
        };
    }

    /**
     * Cek apakah lampiran berupa gambar, dipakai untuk menentukan pratinjau.
     */
    public function isImage(): bool
    {
        return str_starts_with((string) $this->mime_type, 'image/');
    }

    /**
     * Pemilik lampiran.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Pesan yang menjadi asal lampiran.
     *
     * @return BelongsTo<Message, $this>
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }
}
