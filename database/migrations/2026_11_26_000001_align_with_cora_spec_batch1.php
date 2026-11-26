<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Project C.O.R.A. spec alignment, batch 1: equipment keys, Time of ON, alert repeat limit, status/source/action values. */
return new class extends Migration
{
    private const KEYS = ['pump' => 'water_pump', 'fans' => 'ventilation_fans', 'vent' => 'mesh_cover'];

    // target_ranges.metric => time_on_seconds (spec section 6)
    private const TIME_ON = ['humidity_pct' => 180, 'soil_raw' => 120, 'water_distance_cm' => 120];

    private const SOURCES = ['device' => 'auto', 'simulator' => 'auto', 'dashboard' => 'manual'];

    public function up(): void
    {
        Schema::table('target_ranges', function (Blueprint $table) {
            $table->unsignedSmallInteger('time_on_seconds')->default(0)->after('max_value');
            $table->unsignedTinyInteger('max_alert_repeats')->default(5)->after('time_on_seconds');
        });

        Schema::table('alerts', function (Blueprint $table) {
            $table->unsignedSmallInteger('sms_sent_count')->default(0)->after('acknowledged_by');
        });

        foreach (self::TIME_ON as $metric => $seconds) {
            DB::table('target_ranges')->where('metric', $metric)->update(['time_on_seconds' => $seconds]);
        }

        foreach (self::KEYS as $old => $new) {
            DB::table('equipment')->where('key', $old)->update(['key' => $new]);
        }

        DB::table('equipment_commands')->where('action', 'on')->update(['action' => 'ON']);
        DB::table('equipment_commands')->where('action', 'off')->update(['action' => 'OFF']);
        DB::table('equipment_commands')->where('status', 'applied')->update(['status' => 'completed']);

        foreach (self::SOURCES as $old => $new) {
            DB::table('equipment_events')->where('source', $old)->update(['source' => $new]);
            DB::table('equipment')->where('last_source', $old)->update(['last_source' => $new]);
        }
    }

    public function down(): void
    {
        foreach (array_flip(self::KEYS) as $new => $old) {
            DB::table('equipment')->where('key', $new)->update(['key' => $old]);
        }

        DB::table('equipment_commands')->where('action', 'ON')->update(['action' => 'on']);
        DB::table('equipment_commands')->where('action', 'OFF')->update(['action' => 'off']);
        DB::table('equipment_commands')->where('status', 'completed')->update(['status' => 'applied']);

        DB::table('equipment_events')->where('source', 'auto')->update(['source' => 'device']);
        DB::table('equipment_events')->where('source', 'manual')->update(['source' => 'dashboard']);
        DB::table('equipment')->where('last_source', 'auto')->update(['last_source' => 'device']);
        DB::table('equipment')->where('last_source', 'manual')->update(['last_source' => 'dashboard']);

        Schema::table('alerts', fn (Blueprint $table) => $table->dropColumn('sms_sent_count'));
        Schema::table('target_ranges', fn (Blueprint $table) => $table->dropColumn(['time_on_seconds', 'max_alert_repeats']));
    }
};
