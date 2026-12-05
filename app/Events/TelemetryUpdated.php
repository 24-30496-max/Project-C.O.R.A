<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TelemetryUpdated implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public string $deviceId,
        public array $payload,
    ) {}

    public function broadcastOn(): array
    {
        return [new Channel("greenhouse.{$this->deviceId}")];
    }

    public function broadcastAs(): string
    {
        return 'telemetry.updated';
    }
}
