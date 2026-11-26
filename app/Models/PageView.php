<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PageView extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'view_token', 'path', 'route_name', 'article_id', 'user_id', 'session_hash',
        'ip_hash', 'referrer', 'user_agent', 'device_type', 'duration_seconds', 'created_at',
    ];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
