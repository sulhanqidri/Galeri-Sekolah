<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

final class MediaUploadSession extends Model
{
    protected $fillable = [
        'public_id',
        'uploaded_by_user_id',
        'event_id',
        'album_id',
        'reservation_id',
        'media_id',
        'idempotency_key',
        'original_filename',
        'client_mime_type',
        'expected_size_bytes',
        'chunk_size_bytes',
        'total_chunks',
        'received_chunks',
        'status',
        'expires_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'expected_size_bytes' => 'integer',
            'chunk_size_bytes' => 'integer',
            'total_chunks' => 'integer',
            'received_chunks' => 'array',
            'expires_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    protected static function booted(): void
    {
        static::creating(function (MediaUploadSession $session): void {
            $session->public_id ??= (string) Str::ulid();
        });
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function album(): BelongsTo
    {
        return $this->belongsTo(Album::class);
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(MediaUploadReservation::class);
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }
}
