<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'action', 'description', 'meta', 'ip_hash'];

    protected function casts(): array
    {
        return ['meta' => 'array', 'created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Writes one audit-trail entry. Never throws: auditing must not break the action being audited. */
    public static function record(string $action, string $description, array $meta = [], ?User $user = null): void
    {
        try {
            $request = request();
            static::create([
                'user_id' => $user?->id ?? $request->user()?->id,
                'action' => $action,
                'description' => mb_substr($description, 0, 255),
                'meta' => $meta ?: null,
                'ip_hash' => substr(hash_hmac('sha256', (string) $request->ip(), (string) config('app.key')), 0, 40),
            ]);
        } catch (\Throwable) {
            // ignore
        }
    }
}
