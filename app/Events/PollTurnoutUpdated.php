<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Turnout for one poll, on the public "polls" channel. Carries totals only.
 */
class PollTurnoutUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public int $pollId, public int $ballotsCast)
    {
    }

    public function broadcastOn()
    {
        return [new Channel('polls')];
    }

    public function broadcastAs(): string
    {
        return 'poll.turnout';
    }
}
