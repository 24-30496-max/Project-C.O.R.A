<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmsLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'alert_code', 'kind', 'number_masked', 'message', 'status', 'provider_id', 'provider_response', 'error'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
