<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telemetry_readings', function (Blueprint $table): void {
            $table->id();
            $table->string('device_id', 80)->index();
            $table->string('mode', 32)->nullable();
            $table->boolean('estop')->default(false);
            $table->string('status', 32)->nullable();
            $table->decimal('temperature', 8, 3)->nullable();
            $table->decimal('humidity', 8, 3)->nullable();
            $table->decimal('soil_moisture', 10, 3)->nullable();
            $table->decimal('air_volts', 8, 3)->nullable();
            $table->decimal('lux', 12, 3)->nullable();
            $table->decimal('water_level_cm', 8, 3)->nullable();
            $table->unsignedInteger('soil_raw')->nullable();
            $table->json('actuators')->nullable();
            $table->timestamps();
            $table->index(['device_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telemetry_readings');
    }
};
