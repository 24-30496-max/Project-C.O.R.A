<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $row = DB::table('target_ranges')->where('metric', 'gas_raw')->first();
        if (! $row) {
            return;
        }

        DB::table('target_ranges')
            ->where('metric', 'gas_raw')
            ->update([
                'min_value' => $row->min_value ?? 0,
                'max_value' => $row->max_value ?? 30,
                'is_calibrated' => true,
                'note' => 'Percentage index (0–100%). Turns R2 Ventilation Fans ON above maximum (default 30%) and OFF with hysteresis.',
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        DB::table('target_ranges')
            ->where('metric', 'gas_raw')
            ->update([
                'is_calibrated' => false,
                'updated_at' => now(),
            ]);
    }
};
