<?php

namespace App\Support;

use App\Events\VoterPresenceChanged;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Announce a voter's state to the public room wall. Never blocks the caller. */
class Presence
{
    public const VERIFIED = 'verified';
    public const VOTING = 'voting';
    public const DONE = 'done';

    public static function announce(User $voter, string $state): void
    {
        if ($voter->role !== 'voter' || ! $voter->hall) {
            return;
        }

        try {
            broadcast(new VoterPresenceChanged(
                $voter->school_id,
                trim("{$voter->firstName} {$voter->lastName}"),
                $voter->image,
                strtoupper($voter->hall),
                $state,
            ));
        } catch (Throwable $e) {
            Log::warning('Presence broadcast failed: '.$e->getMessage());
        }
    }

    /** Mark a voter verified now and tell the room. */
    public static function verified(User $voter): void
    {
        $voter->forceFill(['verified_at' => now()])->save();
        self::announce($voter, self::VERIFIED);
    }
}
