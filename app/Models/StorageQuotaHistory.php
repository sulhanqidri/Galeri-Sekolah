<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StorageQuotaHistory extends Model
{
    protected $fillable = [
        'actor_user_id',
        'actor_name',
        'previous_quota_bytes',
        'new_quota_bytes',
        'reason',
        'created_at',
    ];

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'previous_quota_bytes' => 'integer',
            'new_quota_bytes' => 'integer',
            'created_at' => 'immutable_datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
