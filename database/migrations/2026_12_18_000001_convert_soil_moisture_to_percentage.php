<?php

use App\Support\SensorConverter;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('sensor_readings', 'soil_moisture')) {
            Schema::table('sensor_readings', function (Blueprint $table) {
                $table->decimal('soil_moisture', 5, 2)->nullable()->after('soil_raw');
            });
        }

        // Backfill percentage soil_moisture from soil_raw on existing rows where missing.
        DB::table('sensor_readings')
            ->whereNull('soil_moisture')
            ->whereNotNull('soil_raw')
            ->orderBy('id')
            ->chunkById(500, function ($rows) {
                foreach ($rows as $row) {
                    $pct = SensorConverter::soilPct((int) $row->soil_raw);
                    if ($pct !== null) {
                        DB::table('sensor_readings')
                            ->where('id', $row->id)
                            ->update(['soil_moisture' => $pct]);
                    }
                }
            });

        // Migrate target_ranges row from soil_raw -> soil_moisture (%).
        $old = DB::table('target_ranges')->where('metric', 'soil_raw')->first();
        $already = DB::table('target_ranges')->where('metric', 'soil_moisture')->first();

        if ($old && ! $already) {
            $min = ($old->min_value !== null && $old->min_value >= 0 && $old->min_value <= 100) ? $old->min_value : 40;
            $max = ($old->max_value !== null && $old->max_value >= 0 && $old->max_value <= 100 && $old->max_value >= $min) ? $old->max_value : 75;

            DB::table('target_ranges')
                ->where('id', $old->id)
                ->update([
                    'metric' => 'soil_moisture',
                    'label' => 'Soil moisture',
                    'unit' => '%',
                    'min_value' => $min,
                    'max_value' => $max,
                    'time_on_seconds' => $old->time_on_seconds ?: 120,
                    'note' => 'Moisture percentage (0–100%). The pump runs up to the Time of ON when below minimum.',
                ]);
        } elseif ($already) {
            DB::table('target_ranges')
                ->where('id', $already->id)
                ->update([
                    'label' => 'Soil moisture',
                    'unit' => '%',
                ]);
            if ($old) {
                DB::table('target_ranges')->where('id', $old->id)->delete();
            }
        }

        // Normalize gas_raw target range from raw ADC (e.g. 100-200) to percentage (0-30%).
        $gas = DB::table('target_ranges')->where('metric', 'gas_raw')->first();
        if ($gas && ($gas->min_value === null || $gas->min_value >= 50 || $gas->max_value === null || $gas->max_value > 100)) {
            DB::table('target_ranges')
                ->where('id', $gas->id)
                ->update([
                    'label' => 'Air quality (MQ-135)',
                    'unit' => '%',
                    'min_value' => 0,
                    'max_value' => 30,
                    'note' => 'Percentage index (0–100%) calibrated from MQ-135 raw ADC bounds. Calibrate after the sensor has warmed up.',
                ]);
        }
    }

    public function down(): void
    {
        $row = DB::table('target_ranges')->where('metric', 'soil_moisture')->first();
        if ($row) {
            DB::table('target_ranges')
                ->where('id', $row->id)
                ->update(['metric' => 'soil_raw']);
        }

        if (Schema::hasColumn('sensor_readings', 'soil_moisture')) {
            Schema::table('sensor_readings', function (Blueprint $table) {
                $table->dropColumn('soil_moisture');
            });
        }
    }
};
