<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TargetsUpdated implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    /**
     * @param  array<string, float|int>  $thresholds
     */
    public function __construct(
        public string $deviceId,
        public array $thresholds,
    ) {}

    public function broadcastOn(): array
    {
        return [new Channel("greenhouse.{$this->deviceId}")];
    }

    public function broadcastAs(): string
    {
        return 'targets.updated';
    }

    /**
     * @return array<string, float|int>
     */
    public function broadcastWith(): array
    {
        return $this->thresholds;
    }
}
