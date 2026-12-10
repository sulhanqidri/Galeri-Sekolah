<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use LogicException;

class Album extends Model
{
    protected $fillable = [
        'title',
        'description',
        'status',
        'created_by_user_id',
    ];

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    protected static function booted(): void
    {
        static::creating(function (Album $album): void {
            $album->public_id ??= (string) Str::ulid();
        });

        static::updating(function (Album $album): void {
            if ($album->isDirty('public_id')) {
                throw new LogicException('The public album identifier is immutable.');
            }
        });
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function media(): HasMany
    {
        return $this->hasMany(Media::class)->orderByDesc('created_at');
    }
}
