<?php

namespace App\Services;

use App\Models\Device;
use App\Models\Equipment;
use App\Models\EquipmentCommand;
use Illuminate\Support\Collection;

/** Device API logic shared by the HTTP endpoints and the demo simulator. */
class DeviceGateway
{
    public function __construct(private EquipmentService $equipment)
    {
    }

    /** Legacy /api/device shape: {id, equipment, action} with short names and lowercase actions. */
    public function pull(Device $device): Collection
    {
        return $this->collect($device)->map(fn (EquipmentCommand $c) => [
            'id' => $c->id,
            'equipment' => Equipment::LEGACY_KEYS[$c->equipment?->key] ?? $c->equipment?->key ?? 'system',
            'action' => in_array($c->action, ['ON', 'OFF'], true) ? strtolower($c->action) : $c->action,
        ])->values();
    }

    /** /api/v1/device/poll shape: {command_id, equipment_key, action}. */
    public function pullV1(Device $device): Collection
    {
        return $this->collect($device)->map(fn (EquipmentCommand $c) => [
            'command_id' => $c->id,
            'equipment_key' => $c->equipment?->key ?? 'system',
            'action' => strtoupper($c->action), // ON | OFF | EMERGENCY_STOP | EMERGENCY_RELEASE
        ])->values();
    }

    /** /api/v1/device/ack: the controller reports an actuator state, optionally for a delivered command. */
    public function acknowledgeV1(Device $device, ?int $commandId, string $equipmentKey, bool $isOn, string $source): void
    {
        $command = null;
        if ($commandId !== null) {
            $command = EquipmentCommand::with('equipment')->where('device_id', $device->id)->find($commandId);
            abort_unless($command, 404);
            $command->forceFill(['status' => 'completed', 'applied_at' => now()])->save();
        }

        $userId = $command?->requested_by;

        if ($command && $command->action === 'emergency_stop') {
            $device->forceFill(['emergency_locked' => true])->save();
            EquipmentCommand::where('device_id', $device->id)
                ->whereIn('status', ['pending', 'delivered'])
                ->whereNotNull('equipment_id')
                ->update([
                    'status' => 'cancelled',
                    'applied_at' => now(),
                    'note' => 'Superseded by Emergency Stop',
                ]);
            foreach (Equipment::all() as $item) {
                $this->equipment->recordState($item, false, 'emergency', $userId);
            }

            return;
        }
        if ($command && $command->action === 'emergency_release') {
            $device->forceFill(['emergency_locked' => false])->save();

            return;
        }

        $item = Equipment::where('key', $equipmentKey)->first();
        if ($item) {
            // Clear any remaining pending/delivered commands for this actuator so the card transitions to Done.
            EquipmentCommand::where('device_id', $device->id)
                ->where('equipment_id', $item->id)
                ->whereIn('status', ['pending', 'delivered'])
                ->update(['status' => 'completed', 'applied_at' => now()]);

            $this->equipment->recordState($item, $isOn, $source, $userId);
        }
    }

    /** Returns pending commands for the device and marks them delivered. */
    private function collect(Device $device): Collection
    {
        $pending = EquipmentCommand::with('equipment:id,key')
            ->where('device_id', $device->id)
            ->where('status', 'pending')
            ->orderBy('id')
            ->get();

        if ($pending->isEmpty()) {
            return $pending;
        }

        $cutoff = now()->subSeconds((int) config('greenhouse.command_ttl_seconds'));
        [$expired, $commands] = $pending->partition(fn (EquipmentCommand $c) => $c->created_at && $c->created_at->lt($cutoff));

        if ($expired->isNotEmpty()) {
            EquipmentCommand::whereIn('id', $expired->pluck('id'))
                ->update(['status' => 'expired', 'note' => 'Not collected in time']);
        }

        if ($commands->isNotEmpty()) {
            EquipmentCommand::whereIn('id', $commands->pluck('id'))
                ->update(['status' => 'delivered', 'delivered_at' => now()]);
        }

        return $commands->values();
    }

    public function acknowledge(Device $device, EquipmentCommand $command, bool $applied, ?string $note = null): void
    {
        if ($command->device_id !== $device->id || $command->status !== 'delivered') {
            return;
        }

        $command->forceFill([
            'status' => $applied ? 'completed' : 'rejected',
            'applied_at' => now(),
            'note' => $note ? mb_substr($note, 0, 160) : $command->note,
        ])->save();

        if (! $applied) {
            return;
        }

        $source = 'manual';

        switch ($command->action) {
            case 'ON':
            case 'OFF':
                if ($command->equipment) {
                    $this->equipment->recordState($command->equipment, $command->action === 'ON', $source, $command->requested_by);
                }
                break;

            case 'emergency_stop':
                $device->forceFill(['emergency_locked' => true])->save();
                EquipmentCommand::where('device_id', $device->id)
                    ->whereIn('status', ['pending', 'delivered'])
                    ->whereNotNull('equipment_id')
                    ->update([
                        'status' => 'cancelled',
                        'applied_at' => now(),
                        'note' => 'Superseded by Emergency Stop',
                    ]);
                // Spec: stops pump, fans, humidifier and lights, and closes the servo vent.
                foreach (Equipment::all() as $item) {
                    $this->equipment->recordState($item, false, 'emergency', $command->requested_by);
                }
                break;

            case 'emergency_release':
                $device->forceFill(['emergency_locked' => false])->save();
                break;
        }
    }
}
