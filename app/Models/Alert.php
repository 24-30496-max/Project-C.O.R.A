<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Alert extends Model
{
    public $timestamps = false;

    protected $fillable = ['code', 'severity', 'message', 'detail', 'opened_at', 'resolved_at', 'archived_at', 'sms_sent_count', 'sms_sent_at'];

    protected function casts(): array
    {
        return ['opened_at' => 'datetime', 'resolved_at' => 'datetime', 'archived_at' => 'datetime', 'sms_sent_at' => 'datetime', 'acknowledged_at' => 'datetime', 'sms_sent_count' => 'integer'];
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('resolved_at')->whereNull('archived_at');
    }

    public function scopeResolved(Builder $query): Builder
    {
        return $query->whereNotNull('resolved_at')->whereNull('archived_at');
    }

    public function scopeArchived(Builder $query): Builder
    {
        return $query->whereNotNull('archived_at');
    }

    public function archive(): bool
    {
        return $this->forceFill(['archived_at' => now()])->save();
    }

    public function acknowledger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }
}
