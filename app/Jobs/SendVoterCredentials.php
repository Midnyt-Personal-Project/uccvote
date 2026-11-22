<?php

namespace App\Jobs;

use App\Events\VerificationVoterFailed;
use App\Events\VerificationVoterUpdate;
use App\Mail\VerifyVoterEmail;
use App\Models\User;
use App\Services\Sms\ArkeselSms;
use App\Support\VoterCredentials;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

/**
 * Sends one voter their verification link + login details by SMS or email.
 * Runs on the notifications queue, is rate limited (see "sms" limiter) and
 * retried with back-off; the verification page updates live via Reverb.
 */
class SendVoterCredentials implements ShouldQueue
{
    use Batchable, Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    public int $maxExceptions = 3;

    public function __construct(
        public int $voterId,
        public string $channel = 'sms',
        public bool $reissueToken = false,
    ) {
        $this->onQueue(config('voting.notification_queue'));
    }

    public function middleware(): array
    {
        return $this->channel === 'sms' ? [new RateLimited('sms')] : [];
    }

    public function backoff(): array
    {
        return [30, 120, 300];
    }

    public function handle(ArkeselSms $sms): void
    {
        if ($this->batch()?->cancelled()) {
            return;
        }

        $voter = User::find($this->voterId);

        if (! $voter || $voter->role !== 'voter') {
            return;
        }

        if ($this->reissueToken || ! VoterCredentials::hasValidToken($voter)) {
            VoterCredentials::issue($voter);
        }

        if ($this->channel === 'email') {
            if (! $voter->email) {
                throw new RuntimeException('Voter has no email address.');
            }
            Mail::to($voter->email)->sendNow(new VerifyVoterEmail($voter, $voter->verificationUrl(), $voter->evotepassword));
        } else {
            $msisdn = $voter->smsPhone();
            if (! $msisdn) {
                // Retrying will not fix a bad number.
                $this->fail(new RuntimeException('Voter has no valid phone number.'));

                return;
            }
            $sms->send($msisdn, VoterCredentials::smsMessage($voter));
        }

        $voter->forceFill(['broadcast_status' => 'sent'])->save();
        broadcast(new VerificationVoterUpdate($voter->school_id, 'sent'));
    }

    public function failed(?Throwable $e): void
    {
        $voter = User::find($this->voterId);

        if (! $voter) {
            return;
        }

        $voter->forceFill(['broadcast_status' => 'failed'])->save();
        Log::warning('Voter credential delivery failed', [
            'school_id' => $voter->school_id,
            'channel' => $this->channel,
            'error' => $e?->getMessage(),
        ]);

        try {
            broadcast(new VerificationVoterFailed($voter->school_id, 'failed'));
        } catch (Throwable) {
            // Reverb being down must not hide the original failure.
        }
    }
}
