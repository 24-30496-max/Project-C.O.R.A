<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TelemetryReading extends Model
{
    protected $fillable = [
        'device_id', 'mode', 'estop', 'status', 'temperature', 'humidity',
        'soil_moisture', 'air_volts', 'lux', 'water_level_cm', 'soil_raw', 'actuators',
    ];

    protected function casts(): array
    {
        return [
            'estop' => 'boolean',
            'temperature' => 'float',
            'humidity' => 'float',
            'soil_moisture' => 'float',
            'air_volts' => 'float',
            'lux' => 'float',
            'water_level_cm' => 'float',
            'soil_raw' => 'integer',
            'actuators' => 'array',
        ];
    }
}
