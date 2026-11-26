<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The ESP32-S3 controller (or the demo simulator).
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->char('api_key_hash', 64)->unique(); // SHA-256 of the device key. The key itself is never stored.
            $table->boolean('is_simulator')->default(false);
            $table->boolean('emergency_locked')->default(false);
            $table->string('firmware', 40)->nullable();
            $table->string('last_ip', 45)->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });

        Schema::create('sensor_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained()->cascadeOnDelete();
            $table->decimal('temperature_c', 5, 2)->nullable();      // DHT22
            $table->decimal('humidity_pct', 5, 2)->nullable();       // DHT22
            $table->unsignedSmallInteger('soil_raw')->nullable();    // capacitive sensor, 12-bit ADC (higher = drier)
            $table->decimal('light_lux', 10, 2)->nullable();         // MAX44009
            $table->decimal('water_distance_cm', 6, 2)->nullable();  // HC-SR04P (larger = lower water)
            $table->unsignedSmallInteger('gas_raw')->nullable();     // MQ-135 (general air-quality change, not CO2)
            $table->boolean('dht_ok')->default(true);
            $table->boolean('emergency_stop')->default(false);
            $table->timestamp('recorded_at')->index();
            $table->index(['device_id', 'recorded_at']);
        });

        Schema::create('equipment', function (Blueprint $table) {
            $table->id();
            $table->string('key', 24)->unique(); // pump, fans, humidifier, grow_lights, vent
            $table->string('label', 80);
            $table->boolean('is_on')->default(false); // for the vent: true = open
            $table->string('last_source', 16)->nullable(); // device | dashboard | simulator
            $table->timestamp('last_changed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('equipment_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->constrained('equipment')->cascadeOnDelete();
            $table->boolean('is_on');
            $table->string('source', 16);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->index();
        });

        // Override requests from the dashboard, collected by the controller on its next reading post.
        Schema::create('equipment_commands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained()->cascadeOnDelete();
            $table->foreignId('equipment_id')->nullable()->constrained('equipment')->cascadeOnDelete();
            $table->string('action', 24); // on | off | emergency_stop | emergency_release
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 12)->default('pending'); // pending | delivered | applied | rejected | expired
            $table->string('note', 160)->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();
            $table->index(['device_id', 'status']);
        });

        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 24);
            $table->string('severity', 10); // warning | critical
            $table->string('message', 60);
            $table->string('detail', 160)->nullable();
            $table->timestamp('opened_at')->index();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('acknowledged_at')->nullable();
            $table->foreignId('acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->index(['code', 'resolved_at']);
        });

        Schema::create('target_ranges', function (Blueprint $table) {
            $table->id();
            $table->string('metric', 32)->unique();
            $table->string('label', 60);
            $table->string('unit', 12)->nullable();
            $table->decimal('min_value', 10, 2)->nullable();
            $table->decimal('max_value', 10, 2)->nullable();
            $table->boolean('is_calibrated')->default(false);
            $table->string('note', 200)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('target_ranges');
        Schema::dropIfExists('alerts');
        Schema::dropIfExists('equipment_commands');
        Schema::dropIfExists('equipment_events');
        Schema::dropIfExists('equipment');
        Schema::dropIfExists('sensor_readings');
        Schema::dropIfExists('devices');
    }
};
