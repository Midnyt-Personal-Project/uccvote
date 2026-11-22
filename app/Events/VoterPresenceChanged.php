<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A voter's photo on the public room wall: verified (blue), voting (green),
 * done (removed). Sent only to observers of that voter's hall.
 */
class VoterPresenceChanged implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public string $schoolId,
        public string $name,
        public ?string $image,
        public string $hall,
        public string $state,
    ) {
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel('room.hall.'.$this->hall)];
    }

    public function broadcastAs(): string
    {
        return 'voter.presence';
    }
}
