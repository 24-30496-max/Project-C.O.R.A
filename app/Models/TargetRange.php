<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TargetRange extends Model
{
    protected $fillable = ['metric', 'label', 'unit', 'min_value', 'max_value', 'time_on_seconds', 'max_alert_repeats', 'is_calibrated', 'note'];

    /** metric column value => key used in the /poll target_ranges JSON (spec section 6). */
    public const POLL_KEYS = [
        'temperature_c' => 'temperature',
        'humidity_pct' => 'humidity',
        'soil_raw' => 'soil',
        'light_lux' => 'light',
        'gas_raw' => 'gas',
        'water_distance_cm' => 'water',
    ];

    public function pollKey(): string
    {
        return self::POLL_KEYS[$this->metric] ?? $this->metric;
    }

    protected function casts(): array
    {
        return ['min_value' => 'float', 'max_value' => 'float', 'time_on_seconds' => 'integer', 'max_alert_repeats' => 'integer', 'is_calibrated' => 'boolean'];
    }
}
