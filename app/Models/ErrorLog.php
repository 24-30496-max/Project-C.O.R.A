<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ErrorLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['level', 'exception', 'message', 'file', 'line', 'method', 'url', 'user_id'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
