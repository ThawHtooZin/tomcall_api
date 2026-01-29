<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    protected $fillable = [
        'user_id',
        'method',
        'path',
        'route_name',
        'status_code',
        'ip',
        'user_agent',
        'duration_ms',
        'query_params',
        'request_body',
    ];

    protected $casts = [
        'query_params' => 'array',
        'request_body' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

