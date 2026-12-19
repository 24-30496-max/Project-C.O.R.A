<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SensorReading extends Model
{
    public $timestamps = false;

    public const METRICS = ['temperature_c', 'humidity_pct', 'soil_moisture', 'light_lux', 'water_distance_cm', 'gas_raw'];

    protected $fillable = [
        'device_id', 'temperature_c', 'humidity_pct', 'soil_raw', 'soil_moisture', 'light_lux',
        'water_distance_cm', 'gas_raw', 'dht_ok', 'emergency_stop', 'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'temperature_c' => 'float',
            'humidity_pct' => 'float',
            'soil_moisture' => 'float',
            'light_lux' => 'float',
            'water_distance_cm' => 'float',
            'soil_raw' => 'integer',
            'gas_raw' => 'integer',
            'dht_ok' => 'boolean',
            'emergency_stop' => 'boolean',
            'recorded_at' => 'datetime',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }
}
