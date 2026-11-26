<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Device extends Model
{
    protected $fillable = ['name', 'api_key_hash', 'is_simulator', 'firmware'];

    protected $hidden = ['api_key_hash'];

    protected function casts(): array
    {
        return [
            'is_simulator' => 'boolean',
            'emergency_locked' => 'boolean',
            'last_seen_at' => 'datetime',
        ];
    }

    /** The controller that reported most recently (this project has one greenhouse). */
    public static function current(): ?self
    {
        return static::query()->orderByDesc('last_seen_at')->orderByDesc('id')->first();
    }

    public function isOnline(): bool
    {
        return $this->last_seen_at !== null
            && $this->last_seen_at->gte(now()->subSeconds((int) config('greenhouse.device_offline_after_seconds')));
    }

    public function readings(): HasMany
    {
        return $this->hasMany(SensorReading::class);
    }

    public function commands(): HasMany
    {
        return $this->hasMany(EquipmentCommand::class);
    }
}
