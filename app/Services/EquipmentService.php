<?php

namespace App\Services;

use App\Events\EquipmentCommandSent;
use App\Exceptions\CommandRejected;
use App\Models\ActivityLog;
use App\Models\Alert;
use App\Models\Device;
use App\Models\Equipment;
use App\Models\EquipmentCommand;
use App\Models\EquipmentEvent;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/** Actuator Control Module (server side): validates and queues overrides, records equipment state. */
class EquipmentService
{
    /** Stores a new state (and one history row) only when it actually changed. */
    public function recordState(Equipment $equipment, bool $on, string $source, ?int $userId = null): void
    {
        if ($equipment->is_on === $on && $equipment->last_changed_at !== null) {
            if ($equipment->last_source !== $source && $source === 'manual') {
                $equipment->forceFill(['last_source' => $source])->save();
            }

            return;
        }

        $equipment->forceFill(['is_on' => $on, 'last_source' => $source, 'last_changed_at' => now()])->save();

        EquipmentEvent::create(['equipment_id' => $equipment->id, 'is_on' => $on, 'source' => $source, 'user_id' => $userId]);
    }

    /** Equipment key => target_ranges.metric that carries its Time of ON (seconds, Admin-adjustable). */
    private const TIME_ON_METRIC = ['water_pump' => 'soil_moisture', 'humidifier' => 'humidity_pct'];

    private const TIME_ON_DEFAULT = ['water_pump' => 120, 'humidifier' => 180];

    /** Time of ON in seconds for one piece of equipment; 0 means "runs while the condition lasts". */
    public function timeOnSeconds(string $key): int
    {
        $metric = self::TIME_ON_METRIC[$key] ?? null;
        if ($metric === null) {
            return 0;
        }

        return (int) (\App\Models\TargetRange::where('metric', $metric)->value('time_on_seconds') ?? self::TIME_ON_DEFAULT[$key]);
    }

    public function request(User $user, Equipment $equipment, bool $on): EquipmentCommand
    {
        if (! $user->canUseDashboard()) {
            throw new CommandRejected('Only approved Farm Staff or Owner/Admin accounts can control greenhouse equipment.');
        }

        $device = $this->usableDevice();

        if ($equipment->key === 'water_pump' && $on && Alert::open()->where('code', 'TANK_LOW')->exists()) {
            throw new CommandRejected('The water tank is low, so the pump is blocked. Refill the tank first.');
        }

        if ($equipment->key === 'water_pump' && $on && Cache::has("pump_lock_until:device:{$device->id}")) {
            throw new CommandRejected('The water pump is in its safety cooldown lock. Wait until the timer reaches 00:00.');
        }

        EquipmentCommand::where('device_id', $device->id)
            ->where('equipment_id', $equipment->id)
            ->where('status', 'pending')
            ->update(['status' => 'expired', 'note' => 'Replaced by a newer command']);

        $command = EquipmentCommand::create([
            'device_id' => $device->id,
            'equipment_id' => $equipment->id,
            'action' => $on ? 'ON' : 'OFF',
            'requested_by' => $user->id,
        ]);

        // Log the manual toggle immediately in Recent changes (EquipmentEvent) so UI reflects it without waiting.
        $this->recordState($equipment, $on, 'manual', $user->id);

        ActivityLog::record(
            'equipment.command',
            sprintf('%s requested: %s %s', $user->name, $equipment->label, $on ? 'on' : 'off'),
            ['equipment' => $equipment->key, 'action' => $command->action],
            $user,
        );
        EquipmentCommandSent::dispatch('esp32-01', $equipment->key, $on);

        return $command;
    }

    public function emergencyStop(User $user): EquipmentCommand
    {
        $device = Device::current();
        if (! $device || ! $device->isOnline()) {
            throw new CommandRejected('The controller is offline. Use the physical emergency button on the greenhouse.');
        }

        // Cancel/supersede any older pending/delivered actuator commands so cards don't stay stuck in Pending.
        EquipmentCommand::where('device_id', $device->id)
            ->whereIn('status', ['pending', 'delivered'])
            ->where(function ($q) {
                $q->whereNotNull('equipment_id')
                    ->orWhere('action', 'emergency_release');
            })
            ->update([
                'status' => 'cancelled',
                'applied_at' => now(),
                'note' => 'Superseded by Emergency Stop',
            ]);

        $command = EquipmentCommand::create([
            'device_id' => $device->id,
            'action' => 'emergency_stop',
            'requested_by' => $user->id,
        ]);

        ActivityLog::record('equipment.emergency_stop', $user->name.' requested an emergency stop', [], $user);
        EquipmentCommandSent::dispatch('esp32-01', 'emergency_stop', true);

        return $command;
    }

    public function emergencyRelease(User $user): EquipmentCommand
    {
        $device = Device::current();
        if (! $device || ! $device->isOnline()) {
            throw new CommandRejected('The controller is offline, so it cannot be unlocked from here.');
        }
        if (! $device->emergency_locked) {
            throw new CommandRejected('The emergency stop is not engaged.');
        }

        $command = EquipmentCommand::create([
            'device_id' => $device->id,
            'action' => 'emergency_release',
            'requested_by' => $user->id,
        ]);

        ActivityLog::record('equipment.emergency_release', $user->name.' requested to unlock the emergency stop', [], $user);
        EquipmentCommandSent::dispatch('esp32-01', 'emergency_stop', false);

        return $command;
    }

    private function usableDevice(): Device
    {
        $device = Device::current();

        if (! $device) {
            throw new CommandRejected('No controller has connected yet.');
        }
        if (! $device->isOnline()) {
            throw new CommandRejected('The controller is offline, so the command cannot be delivered.');
        }
        if ($device->emergency_locked) {
            throw new CommandRejected('The emergency stop is engaged. An Owner/Admin must unlock it first.');
        }

        return $device;
    }
}
