<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\User;
use App\Services\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SmsAlertTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'abcdef0123456789abcdef0123456789abcdef0123456789';

    private int $gatewayStatus = 200;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\GreenhouseSeeder::class);
        config([
            'services.textbee.enabled' => true,
            'services.textbee.key' => 'fake-key-for-tests',
            'services.textbee.device_id' => null,
        ]);
        Http::fake([
            'api.textbee.dev/*' => fn () => Http::response([
                'data' => [
                    'success' => true,
                    'smsBatchId' => 'batch-12345',
                ],
            ], $this->gatewayStatus),
        ]);
    }

    private function report(float $temp, bool $simulator = false): void
    {
        $device = Device::firstOrCreate(
            ['api_key_hash' => hash('sha256', self::KEY)],
            ['name' => 'Controller', 'is_simulator' => $simulator],
        );
        $this->postJson('/api/device/readings', ['temperature_c' => $temp, 'humidity_pct' => 65, 'dht_ok' => true], ['X-Device-Key' => self::KEY])->assertCreated();
    }

    private function subscriber(): User
    {
        return User::factory()->owner()->create(['phone' => '639171234567', 'sms_alerts' => true]);
    }

    public function test_numbers_are_normalised(): void
    {
        $this->assertSame('639171234567', SmsService::normalise('0917 123 4567'));
        $this->assertSame('639171234567', SmsService::normalise('+63 917 123 4567'));
        $this->assertNull(SmsService::normalise('12345'));
        $this->assertSame('6391****567', SmsService::mask('639171234567'));
    }

    public function test_a_new_alert_sends_one_sms_to_each_opted_in_owner(): void
    {
        $this->subscriber();
        $this->subscriber();
        User::factory()->approvedStaff()->create(['phone' => '639181111111', 'sms_alerts' => false]);

        $this->report(31.5);

        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request->url() === 'https://api.textbee.dev/api/v1/gateway/send-sms'
            && $request->hasHeader('x-api-key', 'fake-key-for-tests')
            && $request['recipients'] === ['+639171234567']
            && str_contains($request['message'], 'WARNING: TEMP HIGH')
            && ! str_starts_with(strtoupper($request['message']), 'TEST'));
        $this->assertDatabaseCount('sms_logs', 2);
        $this->assertDatabaseHas('sms_logs', ['status' => 'sent', 'provider_id' => 'batch-12345']);
    }

    public function test_device_id_routes_to_device_specific_endpoint(): void
    {
        config(['services.textbee.device_id' => 'device-abc123']);
        $this->subscriber();

        $this->report(31.5);

        Http::assertSent(fn ($request) => $request->url() === 'https://api.textbee.dev/api/v1/gateway/devices/device-abc123/send-sms'
            && $request->hasHeader('x-api-key', 'fake-key-for-tests')
            && $request['recipients'] === ['+639171234567']);
    }

    public function test_the_same_alert_does_not_repeat_the_sms(): void
    {
        $this->subscriber();

        $this->report(31.5);
        $this->report(32.0);
        $this->report(26.0);
        $this->report(31.8); // new alert, but inside the repeat interval

        Http::assertSentCount(1);
    }

    public function test_sms_repeats_up_to_the_limit_then_stops_and_resets_with_a_new_alert(): void
    {
        config(['services.textbee.repeat_minutes' => 0]);
        $this->subscriber();

        foreach (range(1, 7) as $i) {
            $this->report(31.5);
        }
        Http::assertSentCount(5);
        $this->assertSame(5, \App\Models\Alert::where('code', 'TEMP_HIGH')->first()->sms_sent_count);

        \App\Models\TargetRange::where('metric', 'temperature_c')->update(['max_alert_repeats' => 6]);
        $this->report(31.5);
        Http::assertSentCount(6);

        $this->report(24.0); // resolves
        $this->report(31.5); // new issue, counter starts again
        $this->assertSame(1, \App\Models\Alert::where('code', 'TEMP_HIGH')->whereNull('resolved_at')->first()->sms_sent_count);
    }

    public function test_staff_do_not_receive_sms(): void
    {
        User::factory()->approvedStaff()->create(['phone' => '639171234567', 'sms_alerts' => true]);

        $this->report(33.0);

        Http::assertNothingSent();
    }

    public function test_simulator_alerts_never_send_sms(): void
    {
        $this->subscriber();

        $this->report(33.0, simulator: true);

        Http::assertNothingSent();
    }

    public function test_nothing_is_sent_when_sms_is_switched_off(): void
    {
        config(['services.textbee.enabled' => false]);
        $this->subscriber();

        $this->report(33.0);

        Http::assertNothingSent();
    }

    public function test_unapproved_people_do_not_receive_sms(): void
    {
        User::factory()->create(['phone' => '639171234567', 'sms_alerts' => true]); // not approved

        $this->report(33.0);

        Http::assertNothingSent();
    }

    public function test_a_gateway_failure_is_logged_and_does_not_break_the_report(): void
    {
        $this->gatewayStatus = 500;
        $this->subscriber();

        $this->report(33.0);

        $this->assertDatabaseHas('sms_logs', ['status' => 'failed']);
        $this->assertDatabaseHas('alerts', ['code' => 'TEMP_HIGH']);
    }

    public function test_messages_starting_with_test_are_never_sent(): void
    {
        $this->assertFalse(app(SmsService::class)->send('639171234567', 'Test message', 'alert'));
        Http::assertNothingSent();
        $this->assertDatabaseHas('sms_logs', ['status' => 'skipped']);
    }

    public function test_profile_saves_a_valid_number_and_rejects_a_bad_one(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('profile.sms'), ['phone' => '0917 123 4567', 'sms_alerts' => 1])->assertSessionHasNoErrors();
        $this->assertSame('639171234567', $user->fresh()->phone);
        $this->assertTrue($user->fresh()->sms_alerts);

        $this->actingAs($user)->put(route('profile.sms'), ['phone' => '123', 'sms_alerts' => 1])->assertSessionHasErrors('phone');
    }

    public function test_turning_alerts_on_requires_a_number(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('profile.sms'), ['phone' => '', 'sms_alerts' => 1])->assertSessionHasErrors('phone');
    }

    public function test_the_full_number_is_never_written_to_the_log(): void
    {
        $this->subscriber();
        $this->report(33.0);

        $this->assertDatabaseMissing('sms_logs', ['number_masked' => '639171234567']);
    }

    public function test_a_silent_controller_raises_one_alert_and_sms_then_clears(): void
    {
        $this->subscriber();
        $this->report(24.0);
        $this->artisan('greenhouse:check-connection')->assertSuccessful();
        $this->assertDatabaseCount('alerts', 0); // still reporting: nothing to raise

        $this->travel(5)->minutes();
        $this->artisan('greenhouse:check-connection')->assertSuccessful();
        $this->artisan('greenhouse:check-connection')->assertSuccessful(); // second run must not duplicate

        $this->assertDatabaseCount('alerts', 1);
        $this->assertDatabaseHas('alerts', ['code' => 'OFFLINE', 'resolved_at' => null]);
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => str_contains($request['message'], 'NO DATA FROM CONTROLLER'));

        $this->report(24.0); // the controller comes back
        $this->assertDatabaseMissing('alerts', ['code' => 'OFFLINE', 'resolved_at' => null]);
    }

    public function test_the_demo_simulator_never_raises_a_silent_controller_alert(): void
    {
        $this->subscriber();
        $this->report(24.0, simulator: true);
        $this->travel(10)->minutes();
        $this->artisan('greenhouse:check-connection')->assertSuccessful();

        $this->assertDatabaseCount('alerts', 0);
        Http::assertNothingSent();
    }
}
