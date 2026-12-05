<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class EquipmentCommandSent implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public string $deviceId,
        public string $actuator,
        public bool $state
    ) {}

    public function broadcastOn(): array
    {
        return [new Channel("greenhouse.{$this->deviceId}")];
    }

    public function broadcastAs(): string
    {
        return 'equipment.command';
    }
}