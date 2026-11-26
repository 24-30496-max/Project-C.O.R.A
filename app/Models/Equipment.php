<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Equipment extends Model
{
    protected $table = 'equipment';

    /** Standardised key => name used by the legacy /api/device endpoints. */
    public const LEGACY_KEYS = ['water_pump' => 'pump', 'ventilation_fans' => 'fans', 'mesh_cover' => 'vent'];

    protected $fillable = ['key', 'label', 'is_on'];

    public function getRouteKeyName(): string
    {
        return 'key';
    }

    protected function casts(): array
    {
        return ['is_on' => 'boolean', 'last_changed_at' => 'datetime'];
    }

    public function stateLabel(): string
    {
        return config("greenhouse.equipment.{$this->key}.".($this->is_on ? 'on' : 'off'), $this->is_on ? 'On' : 'Off');
    }

    public function events(): HasMany
    {
        return $this->hasMany(EquipmentEvent::class);
    }
}
