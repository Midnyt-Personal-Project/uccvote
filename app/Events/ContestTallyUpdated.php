<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/** Live tally on the public contest page and the landing page. */
class ContestTallyUpdated implements ShouldBroadcastNow
{
    use Dispatchable;

    public function __construct(public int $contestId, public int $nomineeId, public int $votes) {}

    public function broadcastOn(): array
    {
        return [new Channel('contests')];
    }

    public function broadcastAs(): string
    {
        return 'contest.tally';
    }
}
