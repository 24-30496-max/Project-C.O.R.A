<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Device;
use App\Models\Equipment;
use App\Models\EquipmentCommand;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeviceApiTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'abcdef0123456789abcdef0123456789abcdef0123456789';

    private Device $device;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\GreenhouseSeeder::class);
        $this->device = Device::create(['name' => 'Test controller', 'api_key_hash' => hash('sha256', self::KEY)]);
    }

    private function report(array $extra = [])
    {
        return $this->postJson('/api/device/readings', array_merge([
            'temperature_c' => 26.5, 'humidity_pct' => 65, 'soil_raw' => 1500, 'light_lux' => 5000,
            'water_distance_cm' => 8, 'gas_raw' => 900, 'dht_ok' => true, 'emergency_stop' => false,
            'outputs' => ['pump' => false, 'fans' => false, 'humidifier' => false, 'grow_lights' => false, 'vent_open' => true],
        ], $extra), ['X-Device-Key' => self::KEY]);
    }

    public function test_requests_without_a_valid_key_are_refused(): void
    {
        $this->postJson('/api/device/readings', [])->assertUnauthorized();
        $this->postJson('/api/device/readings', [], ['X-Device-Key' => str_repeat('x', 48)])->assertUnauthorized();
    }

    public function test_the_device_key_is_stored_only_as_a_hash(): void
    {
        $this->assertNotSame(self::KEY, $this->device->getRawOriginal('api_key_hash'));
        $this->assertArrayNotHasKey('api_key_hash', $this->device->toArray());
    }

    public function test_a_reading_is_stored_and_equipment_state_is_synced(): void
    {
        $this->report(['outputs' => ['pump' => true, 'fans' => false, 'humidifier' => false, 'grow_lights' => true, 'vent_open' => true]])
            ->assertCreated()->assertJsonPath('ok', true);

        $this->assertDatabaseHas('sensor_readings', ['device_id' => $this->device->id, 'soil_raw' => 1500]);
        $this->assertTrue(Equipment::where('key', 'water_pump')->first()->is_on);
        $this->assertTrue(Equipment::where('key', 'grow_lights')->first()->is_on);
        $this->assertNotNull($this->device->fresh()->last_seen_at);
    }

    public function test_out_of_range_values_are_rejected(): void
    {
        $this->report(['humidity_pct' => 140])->assertUnprocessable();
        $this->report(['soil_raw' => 99999])->assertUnprocessable();
    }

    public function test_high_temperature_opens_and_clears_an_alert(): void
    {
        $this->report(['temperature_c' => 31.2])->assertCreated();
        $this->assertDatabaseHas('alerts', ['code' => 'TEMP_HIGH', 'resolved_at' => null]);

        $this->report(['temperature_c' => 23.5])->assertCreated();
        $this->assertSame(0, Alert::open()->where('code', 'TEMP_HIGH')->count());
    }

    public function test_one_open_alert_per_condition(): void
    {
        $this->report(['water_distance_cm' => 30]);
        $this->report(['water_distance_cm' => 31]);

        $this->assertSame(1, Alert::open()->where('code', 'TANK_LOW')->count());
    }

    public function test_dashboard_command_is_delivered_then_confirmed(): void
    {
        $this->report();
        $staff = User::factory()->approvedStaff()->create();

        $this->actingAs($staff)->post(route('dashboard.equipment.toggle', ['equipment' => 'ventilation_fans']), ['on' => 1])->assertRedirect();
        $command = EquipmentCommand::firstOrFail();
        $this->assertSame('pending', $command->status);

        $response = $this->report()->assertCreated();
        $response->assertJsonPath('commands.0.equipment', 'fans')->assertJsonPath('commands.0.action', 'on');
        $this->assertSame('delivered', $command->fresh()->status);

        $this->postJson("/api/device/commands/{$command->id}/ack", ['applied' => true], ['X-Device-Key' => self::KEY])->assertOk();
        $this->assertSame('completed', $command->fresh()->status);
        $this->assertTrue(Equipment::where('key', 'ventilation_fans')->first()->is_on);
        $this->assertDatabaseHas('activity_logs', ['action' => 'equipment.command']);
    }

    public function test_pump_is_blocked_while_the_tank_is_low(): void
    {
        $this->report(['water_distance_cm' => 35]);
        $staff = User::factory()->approvedStaff()->create();

        $this->actingAs($staff)->post(route('dashboard.equipment.toggle', ['equipment' => 'water_pump']), ['on' => 1])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('equipment_commands', 0);
    }

    public function test_commands_are_refused_when_the_controller_is_offline(): void
    {
        $this->report();
        $this->device->forceFill(['last_seen_at' => now()->subMinutes(10)])->save();
        $staff = User::factory()->approvedStaff()->create();

        $this->actingAs($staff)->post(route('dashboard.equipment.toggle', ['equipment' => 'ventilation_fans']), ['on' => 1])
            ->assertSessionHas('error');
        $this->assertDatabaseCount('equipment_commands', 0);
    }

    public function test_emergency_stop_locks_everything_until_the_owner_unlocks(): void
    {
        $this->report(['outputs' => ['pump' => true, 'fans' => true, 'humidifier' => false, 'grow_lights' => false, 'vent_open' => true]]);
        $staff = User::factory()->approvedStaff()->create();
        $owner = User::factory()->owner()->create();

        $this->actingAs($staff)->post(route('dashboard.equipment.stop'))->assertRedirect();
        $command = EquipmentCommand::where('action', 'emergency_stop')->firstOrFail();

        $this->report(['emergency_stop' => true])->assertCreated();
        $this->postJson("/api/device/commands/{$command->id}/ack", ['applied' => true], ['X-Device-Key' => self::KEY])->assertOk();

        $this->assertTrue($this->device->fresh()->emergency_locked);
        $this->assertSame(0, Equipment::where('is_on', true)->count());
        $this->assertDatabaseHas('alerts', ['code' => 'EMERGENCY', 'resolved_at' => null]);

        $this->actingAs($staff)->post(route('dashboard.equipment.toggle', ['equipment' => 'ventilation_fans']), ['on' => 1])->assertSessionHas('error');
        $this->actingAs($staff)->post(route('dashboard.equipment.release'))->assertForbidden();
        $this->actingAs($owner)->post(route('dashboard.equipment.release'))->assertRedirect();
        $this->assertDatabaseHas('equipment_commands', ['action' => 'emergency_release']);
    }

    public function test_dashboard_api_returns_the_latest_snapshot(): void
    {
        $this->report(['temperature_c' => 28.1]);
        $staff = User::factory()->approvedStaff()->create();

        $this->actingAs($staff)->getJson(route('dashboard.api.latest'))
            ->assertOk()
            ->assertJsonPath('device.online', true)
            ->assertJsonPath('metrics.0.key', 'temperature_c')
            ->assertJsonPath('metrics.0.value', 28.1);
    }

    public function test_history_endpoint_validates_input_and_returns_points(): void
    {
        $this->report();
        $staff = User::factory()->approvedStaff()->create();

        $this->actingAs($staff)->getJson(route('dashboard.api.history', ['metric' => 'temperature_c; DROP TABLE users', 'range' => '24h']))->assertUnprocessable();
        $this->actingAs($staff)->getJson(route('dashboard.api.history', ['metric' => 'temperature_c', 'range' => '24h']))
            ->assertOk()->assertJsonCount(1, 'points');
    }

    public function test_csv_export_downloads(): void
    {
        $this->report();
        $staff = User::factory()->approvedStaff()->create();

        $this->actingAs($staff)->get(route('dashboard.export', ['days' => 1]))->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }

    public function test_manual_command_and_manual_telemetry_stay_labeled_manual_while_auto_stays_auto(): void
    {
        $this->report();
        $staff = User::factory()->approvedStaff()->create();

        // 1. User triggers a manual command; stale opposite telemetry before ack must not flip it to auto.
        $this->actingAs($staff)->post(route('dashboard.equipment.toggle', ['equipment' => 'ventilation_fans']), ['on' => 1])->assertRedirect();
        $this->report(['outputs' => ['pump' => false, 'fans' => false, 'humidifier' => false, 'grow_lights' => false, 'vent_open' => true]])->assertCreated();

        $fans = Equipment::where('key', 'ventilation_fans')->firstOrFail();
        $this->assertTrue($fans->is_on);
        $this->assertSame('manual', $fans->last_source);

        // 2. Device acks the command, then sends telemetry; source must remain manual.
        $command = EquipmentCommand::latest('id')->firstOrFail();
        $this->postJson("/api/device/commands/{$command->id}/ack", ['applied' => true], ['X-Device-Key' => self::KEY])->assertOk();
        $this->report(['outputs' => ['pump' => false, 'fans' => true, 'humidifier' => false, 'grow_lights' => false, 'vent_open' => true]])->assertCreated();

        $this->assertSame('manual', $fans->fresh()->last_source);
        $this->assertSame('manual', $fans->events()->latest('id')->first()->source);

        // 3. ESP32 reports manual_override / source: manual via /api/devices/telemetry.
        $this->postJson('/api/devices/telemetry', [
            'device_id' => 'esp32-01',
            'mode' => 'manual',
            'source' => 'manual',
            'manual_override' => true,
            'estop' => false,
            'status' => 'MANUAL',
            'actuators' => ['grow_lights' => true],
        ], ['X-API-Key' => self::KEY])->assertCreated();

        $lights = Equipment::where('key', 'grow_lights')->firstOrFail();
        $this->assertTrue($lights->is_on);
        $this->assertSame('manual', $lights->last_source);

        // 4. True automation trigger (mode: auto, no matching manual command) stays labeled auto.
        $this->postJson('/api/devices/telemetry', [
            'device_id' => 'esp32-01',
            'mode' => 'auto',
            'source' => 'auto',
            'manual_override' => false,
            'estop' => false,
            'status' => 'AUTO',
            'actuators' => ['humidifier' => true],
        ], ['X-API-Key' => self::KEY])->assertCreated();

        $humidifier = Equipment::where('key', 'humidifier')->firstOrFail();
        $this->assertTrue($humidifier->is_on);
        $this->assertSame('auto', $humidifier->last_source);
    }
}
