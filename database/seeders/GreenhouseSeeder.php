<?php

namespace Database\Seeders;

use App\Models\Equipment;
use App\Models\TargetRange;
use Illuminate\Database\Seeder;

class GreenhouseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('greenhouse.equipment') as $key => $cfg) {
            Equipment::firstOrCreate(['key' => $key], ['label' => $cfg['label'], 'is_on' => false])->update(['label' => $cfg['label']]);
        }

        // Order matters: it is the order of the sensor tabs on the History page.
        $ranges = [
            ['temperature_c', 'Air temperature', '°C', 20, 25, 0, true,
                'Spec target range for lettuce. Adjust for the season.'],
            ['humidity_pct', 'Air humidity', '%', 50, 80, 180, false,
                'Starting point. Adjust to your lettuce variety and the season. Misting runs up to the Time of ON.'],
            ['soil_raw', 'Soil moisture (raw reading)', 'raw', 1300, 2450, 120, false,
                'This capacitive sensor reads higher when the coconut coir is drier. Calibrate the dry and wet readings in your own cups. The pump runs up to the Time of ON.'],
            ['light_lux', 'Light', 'lux', 10, 10000, 0, false,
                'The grow lights switch on below the minimum (darkness) and the mesh cover closes above the maximum. Starting point: calibrate for your site.'],
            ['water_distance_cm', 'Water level (distance to surface)', 'cm', 5, 20, 120, false,
                'A larger distance means a lower water level. Measure the distance at your real lowest safe tank level.'],
            ['gas_raw', 'Air quality (MQ-135, raw reading)', 'raw', 0, 850, 0, false,
                'Shows general air-quality change, not CO₂. Calibrate after the sensor has warmed up.'],
        ];

        foreach ($ranges as [$metric, $label, $unit, $min, $max, $timeOn, $calibrated, $note]) {
            TargetRange::firstOrCreate(['metric' => $metric], [
                'label' => $label, 'unit' => $unit, 'min_value' => $min, 'max_value' => $max,
                'time_on_seconds' => $timeOn, 'max_alert_repeats' => 5,
                'is_calibrated' => $calibrated, 'note' => $note,
            ]);
        }
    }
}
