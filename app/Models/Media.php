<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use LogicException;

class Media extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'album_id',
        'uploaded_by_user_id',
        'media_type',
        'original_disk',
        'original_path',
        'original_filename',
        'original_mime_type',
        'original_size_bytes',
        'processing_status',
        'moderation_status',
        'publication_status',
        'title',
        'caption',
        'width',
        'height',
        'duration_milliseconds',
        'thumbnail_disk',
        'thumbnail_path',
        'web_disk',
        'web_path',
        'web_mime_type',
        'poster_disk',
        'poster_path',
        'derived_size_bytes',
        'processing_attempts',
        'processing_error_code',
        'processed_at',
        'reviewed_by_user_id',
        'reviewed_at',
        'published_by_user_id',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'original_size_bytes' => 'integer',
            'derived_size_bytes' => 'integer',
            'processing_attempts' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'duration_milliseconds' => 'integer',
            'processed_at' => 'immutable_datetime',
            'reviewed_at' => 'immutable_datetime',
            'published_at' => 'immutable_datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    protected static function booted(): void
    {
        static::creating(function (Media $media): void {
            $media->public_id ??= (string) Str::ulid();
        });

        static::updating(function (Media $media): void {
            if ($media->isDirty('public_id')) {
                throw new LogicException('The public media identifier is immutable.');
            }
        });
    }

    public function album(): BelongsTo
    {
        return $this->belongsTo(Album::class);
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }

    public function publishedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by_user_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(MediaEvent::class)->orderBy('id');
    }
}
