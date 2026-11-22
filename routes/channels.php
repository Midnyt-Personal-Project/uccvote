<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

// Live strong-room feed: who logged in, turnout, per-candidate counts.
Broadcast::channel('strongrooms', function (User $user) {
    return $user->hasRole('admin', 'moderator', 'super_moderator', 'verification_officer');
});

// Verification desk feed: credential SMS/email delivery status.
Broadcast::channel('verification', function (User $user) {
    return $user->hasRole('admin', 'moderator', 'verification_officer');
});

// Public room voter wall, one channel per hall. Admins and super moderators
// watch every hall; moderators and verification officers only their own.
Broadcast::channel('room.hall.{hall}', function (User $user, string $hall) {
    if ($user->hasRole('admin', 'super_moderator')) {
        return true;
    }

    return $user->hasRole('moderator', 'verification_officer') && strcasecmp((string) $user->hall, $hall) === 0;
});

// "polls" is a public channel (no auth callback needed): poll opened/closed
// and turnout totals only, never who voted for whom.
