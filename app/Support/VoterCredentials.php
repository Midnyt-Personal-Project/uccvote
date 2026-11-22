<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Str;

/**
 * Issues verification tokens and builds the credential message that goes
 * out by SMS, email or the CSV/Excel export for bulk SMS platforms.
 */
class VoterCredentials
{
    /**
     * Give the voter a fresh verification link (and a login password if they
     * have none). The stored login password always equals evotepassword.
     */
    public static function issue(User $voter, ?int $ttlMinutes = null): User
    {
        $ttlMinutes ??= config('voting.verification_ttl_hours') * 60;

        if (blank($voter->evotepassword)) {
            $voter->evotepassword = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        }

        $voter->forceFill([
            'email_verification_token' => Str::random(64),
            'email_verification_expires_at' => now()->addMinutes($ttlMinutes),
            'password' => $voter->evotepassword,
        ])->save();

        return $voter;
    }

    public static function hasValidToken(User $voter): bool
    {
        return $voter->email_verification_token
            && $voter->email_verification_expires_at
            && now()->lessThan($voter->email_verification_expires_at);
    }

    public static function smsMessage(User $voter): string
    {
        return "Hello {$voter->firstName}, UCC e-Voting: verify here {$voter->verificationUrl()} "
            ."Username: {$voter->school_id} Password: {$voter->evotepassword} "
            .'Vote here: '.config('voting.voter_login_url');
    }
}
