<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class MediaUploadReservation extends Model
{
    protected $fillable = [
        'uploaded_by_user_id',
        'album_id',
        'media_id',
        'idempotency_key',
        'status',
        'original_size_bytes',
        'reserved_bytes',
        'original_path',
        'expires_at',
        'finalized_at',
        'release_reason_code',
    ];

    protected function casts(): array
    {
        return [
            'original_size_bytes' => 'integer',
            'reserved_bytes' => 'integer',
            'expires_at' => 'immutable_datetime',
            'finalized_at' => 'immutable_datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    protected static function booted(): void
    {
        static::creating(function (MediaUploadReservation $reservation): void {
            $reservation->public_id ??= (string) Str::ulid();
        });
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }

    public function album(): BelongsTo
    {
        return $this->belongsTo(Album::class);
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }
}
