<?php

namespace Tests\Feature;

use App\Events\TargetsUpdated;
use App\Models\Device;
use App\Models\Equipment;
use App\Models\EquipmentCommand;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class DeviceApiV1Test extends TestCase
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

    private function h(): array
    {
        return ['X-API-Key' => self::KEY];
    }

    public function test_telemetry_returns_status_ok_and_stores_a_reading(): void
    {
        $this->postJson('/api/v1/device/telemetry', ['temperature_c' => 24.5, 'humidity_pct' => 68, 'soil_raw' => 1850, 'light_lux' => 420.5, 'water_distance_cm' => 12.4, 'gas_raw' => 510], $this->h())
            ->assertOk()->assertJsonPath('status', 'ok')->assertJsonStructure(['status', 'reading_id']);
        $this->assertNotNull($this->device->fresh()->last_seen_at);
    }

    public function test_poll_and_ack_update_the_heartbeat_and_follow_the_spec_shapes(): void
    {
        $this->getJson('/api/v1/device/poll', [])->assertUnauthorized();

        $staff = User::factory()->approvedStaff()->create();
        $this->postJson('/api/v1/device/telemetry', ['temperature_c' => 24], $this->h())->assertOk();
        $this->actingAs($staff)->post(route('dashboard.equipment.toggle', ['equipment' => 'water_pump']), ['on' => 1])->assertRedirect();

        $poll = $this->getJson('/api/v1/device/poll', $this->h())->assertOk()
            ->assertJsonPath('emergency_locked', false)
            ->assertJsonPath('target_ranges.soil.time_on_seconds', 120)
            ->assertJsonPath('target_ranges.humidity.time_on_seconds', 180)
            ->assertJsonPath('commands.0.equipment_key', 'water_pump')
            ->assertJsonPath('commands.0.action', 'ON');
        $id = $poll->json('commands.0.command_id');

        $this->postJson('/api/v1/device/ack', ['command_id' => $id, 'equipment_key' => 'water_pump', 'is_on' => true, 'source' => 'manual'], $this->h())
            ->assertOk()->assertExactJson(['status' => 'acknowledged']);

        $this->assertSame('completed', EquipmentCommand::find($id)->status);
        $this->assertTrue(Equipment::where('key', 'water_pump')->first()->is_on);
        $this->postJson('/api/v1/device/ack', ['equipment_key' => 'humidifier', 'is_on' => true, 'source' => 'bogus'], $this->h())->assertStatus(422);
    }

    public function test_poll_includes_thresholds_and_updating_targets_broadcasts_targets_updated(): void
    {
        $this->getJson('/api/v1/device/poll', $this->h())
            ->assertOk()
            ->assertJsonPath('thresholds.temp_on', 25)
            ->assertJsonPath('thresholds.temp_off', 20)
            ->assertJsonPath('thresholds.hum_low', 50)
            ->assertJsonPath('thresholds.hum_high', 80)
            ->assertJsonPath('thresholds.soil_dry', 40.17)
            ->assertJsonPath('thresholds.soil_wet', 68.25)
            ->assertJsonPath('thresholds.lux_on', 10)
            ->assertJsonPath('thresholds.mq_on', 0.68)
            ->assertJsonPath('thresholds.tank_warn_cm', 20)
            ->assertJsonMissingPath('thresholds.hum_exh')
            ->assertJsonMissingPath('thresholds.day_start_hour')
            ->assertJsonMissingPath('thresholds.day_end_hour');

        Event::fake([TargetsUpdated::class]);

        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->put(route('dashboard.targets.update'), [
                'ranges' => [
                    'temperature_c' => ['min' => 19, 'max' => 27.5],
                    'humidity_pct' => ['min' => 55, 'max' => 85],
                ],
            ])
            ->assertRedirect();

        Event::assertDispatched(TargetsUpdated::class, function (TargetsUpdated $event) {
            return $event->deviceId === 'esp32-01'
                && $event->broadcastAs() === 'targets.updated'
                && $event->broadcastOn()[0]->name === 'greenhouse.esp32-01'
                && $event->broadcastWith()['temp_on'] === 27.5
                && $event->broadcastWith()['temp_off'] === 19.0
                && $event->broadcastWith()['hum_low'] === 55.0
                && $event->broadcastWith()['hum_high'] === 85.0
                && ! array_key_exists('day_start_hour', $event->broadcastWith());
        });

        $this->getJson('/api/v1/device/poll', $this->h())
            ->assertOk()
            ->assertJsonPath('thresholds.temp_on', 27.5)
            ->assertJsonPath('thresholds.temp_off', 19)
            ->assertJsonPath('thresholds.hum_low', 55)
            ->assertJsonPath('thresholds.hum_high', 85);
    }
}
