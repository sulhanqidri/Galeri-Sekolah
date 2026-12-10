<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MediaEvent extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'media_id',
        'actor_user_id',
        'event_type',
        'from_processing_status',
        'to_processing_status',
        'from_moderation_status',
        'to_moderation_status',
        'from_publication_status',
        'to_publication_status',
        'reason_code',
        'details',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'details' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
