<?php

namespace App\Support;

use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Queue an email without letting a mail/queue problem break the request.
 * Used after records are saved and a one-time password is about to be shown:
 * a failure here must not turn into a 500 that loses that password.
 */
class SafeMail
{
    public static function queue(?string $to, Mailable $mailable): bool
    {
        if (blank($to)) {
            return false;
        }

        try {
            Mail::to($to)->queue($mailable);

            return true;
        } catch (Throwable $e) {
            Log::error('Could not queue email', ['to' => $to, 'mail' => $mailable::class, 'error' => $e->getMessage()]);

            return false;
        }
    }
}
