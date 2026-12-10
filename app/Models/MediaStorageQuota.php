<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MediaStorageQuota extends Model
{
    protected $table = 'media_storage_quotas';

    protected $primaryKey = 'scope_key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'scope_key',
        'quota_bytes',
        'used_bytes',
        'reserved_bytes',
    ];

    protected function casts(): array
    {
        return [
            'quota_bytes' => 'integer',
            'used_bytes' => 'integer',
            'reserved_bytes' => 'integer',
        ];
    }
}
