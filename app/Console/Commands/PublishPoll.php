<?php

namespace App\Console\Commands;

use App\Events\pollStatus;
use App\Models\Poll;
use App\Models\PollSettings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Runs every minute. Each poll is opened and closed on its own schedule
 * (start_date + start_time → end_date/start_date + end_time), so several
 * elections can overlap. Status changes are broadcast so pages update live.
 */
class PublishPoll extends Command
{
    protected $signature = 'app:publish-poll';

    protected $description = 'Open polls whose start time has arrived and close polls whose end time has passed';

    public function handle(): int
    {
        $now = now();
        $opened = 0;
        $closed = 0;

        foreach (Poll::whereIn('status', ['inactive', 'active'])->get() as $poll) {
            $startsAt = $poll->startsAt();
            $endsAt = $poll->endsAt();

            if ($poll->status === 'inactive' && $startsAt && $startsAt->lessThanOrEqualTo($now)
                && (! $endsAt || $endsAt->greaterThan($now))) {
                $poll->update(['status' => 'active']);
                $this->announce($poll, 'active');
                $opened++;
            } elseif ($poll->status === 'active' && $endsAt && $endsAt->lessThanOrEqualTo($now)) {
                $poll->update(['status' => 'complete']);

                // Results are public once the poll closes: show names and pictures again.
                PollSettings::where('poll_id', $poll->id)->update([
                    'hide_profile_pictures' => false,
                    'hash_voter_names_numbers' => false,
                    'hash_voter_names_Alphabet' => false,
                ]);

                $this->announce($poll, 'complete');
                $closed++;
            }
        }

        $this->info("Opened {$opened} poll(s), closed {$closed} poll(s) at {$now->toDateTimeString()}.");

        return self::SUCCESS;
    }

    private function announce(Poll $poll, string $status): void
    {
        try {
            broadcast(new pollStatus($poll->id, $status, 'system'));
        } catch (Throwable $e) {
            Log::warning("Could not broadcast status of poll {$poll->id}: {$e->getMessage()}");
        }
    }
}
