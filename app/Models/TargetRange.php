<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class TargetRange extends Model
{
    protected $fillable = ['metric', 'label', 'unit', 'min_value', 'max_value', 'time_on_seconds', 'max_alert_repeats', 'is_calibrated', 'note'];

    /** metric column value => key used in the /poll target_ranges JSON (spec section 6). */
    public const POLL_KEYS = [
        'temperature_c' => 'temperature',
        'humidity_pct' => 'humidity',
        'soil_moisture' => 'soil',
        'soil_raw' => 'soil',
        'light_lux' => 'light',
        'gas_raw' => 'gas',
        'water_distance_cm' => 'water',
    ];

    public function pollKey(): string
    {
        return self::POLL_KEYS[$this->metric] ?? $this->metric;
    }

    /**
     * Map target_ranges rows to the flat ESP32 thresholds payload.
     * Any metric or bound that is missing/null is omitted so the ESP32 keeps its current value.
     *
     * @return array<string, float|int>
     */
    public static function toThresholds(?Collection $ranges = null): array
    {
        $ranges = ($ranges ?? static::all())->keyBy('metric');
        $thresholds = [];

        if ($temp = $ranges->get('temperature_c')) {
            if ($temp->max_value !== null) {
                $thresholds['temp_on'] = (float) $temp->max_value;
            }
            if ($temp->min_value !== null) {
                $thresholds['temp_off'] = (float) $temp->min_value;
            }
        }

        if ($hum = $ranges->get('humidity_pct')) {
            if ($hum->min_value !== null) {
                $thresholds['hum_low'] = (float) $hum->min_value;
            }
            if ($hum->max_value !== null) {
                $thresholds['hum_high'] = (float) $hum->max_value;
            }
        }

        if ($soil = ($ranges->get('soil_moisture') ?? $ranges->get('soil_raw'))) {
            if ($soil->min_value !== null) {
                $minPct = round(max(0.0, min(100.0, (float) $soil->min_value)), 1);
                $thresholds['soil_dry'] = $minPct;
                $thresholds['soil_min'] = $minPct;
            }
            if ($soil->max_value !== null) {
                $maxPct = round(max(0.0, min(100.0, (float) $soil->max_value)), 1);
                $thresholds['soil_wet'] = $maxPct;
                $thresholds['soil_max'] = $maxPct;
            }
        }

        if ($light = $ranges->get('light_lux')) {
            if ($light->min_value !== null) {
                $thresholds['lux_on'] = (float) $light->min_value;
            }
        }

        if ($gas = $ranges->get('gas_raw')) {
            if ($gas->min_value !== null) {
                $thresholds['gas_min_pct'] = round(max(0.0, min(100.0, (float) $gas->min_value)), 1);
            }
            if ($gas->max_value !== null) {
                $maxPct = round(max(0.0, min(100.0, (float) $gas->max_value)), 1);
                $thresholds['gas_max_pct'] = $maxPct;

                $clean = (float) config('cora.mq_adc_clean', 150);
                $alert = (float) config('cora.mq_adc_alert', 1500);
                $raw = $clean + (($maxPct / 100.0) * ($alert - $clean));
                $thresholds['mq_on'] = round(($raw / 4095) * 3.3, 2);
            }
            $thresholds['gas_enabled'] = (bool) $gas->is_calibrated;
        }

        if ($water = $ranges->get('water_distance_cm')) {
            if ($water->max_value !== null) {
                $thresholds['tank_warn_cm'] = (float) $water->max_value;
            }
        }

        return $thresholds;
    }

    protected function casts(): array
    {
        return ['min_value' => 'float', 'max_value' => 'float', 'time_on_seconds' => 'integer', 'max_alert_repeats' => 'integer', 'is_calibrated' => 'boolean'];
    }
}
