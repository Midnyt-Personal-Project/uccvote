<?php

namespace App\Jobs;

use App\Models\ContestPayment;
use App\Services\Payments\Paystack;
use App\Services\Sms\ArkeselSms;
use App\Support\ContestVotes;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Sends the mobile money approval prompt for a USSD vote purchase.
 * Votes are only added once Paystack confirms (webhook or instant success).
 */
class ChargeContestMobileMoney implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public $tries = 1; // Never charge twice.

    public function __construct(public int $paymentId) {}

    public function handle(Paystack $paystack, ArkeselSms $sms): void
    {
        $payment = ContestPayment::with(['contest', 'nominee'])->find($this->paymentId);

        if (! $payment || $payment->status !== 'pending') {
            return;
        }

        if ($paystack->fake()) {
            ContestVotes::settle($payment->reference, ['status' => 'success', 'amount' => $payment->amount, 'currency' => 'GHS']);

            return;
        }

        $provider = Paystack::providerFor($payment->network);

        try {
            if (! $provider) {
                throw new \RuntimeException('Mobile money is not supported on this network.');
            }

            $data = $paystack->chargeMobileMoney(
                $payment->email, $payment->amount, $payment->reference, '0'.substr($payment->phone, 3), $provider,
                ['contest' => $payment->contest->title, 'nominee' => $payment->nominee->name, 'votes' => $payment->votes],
            );
        } catch (\Throwable $e) {
            report($e);
            $data = ['status' => 'failed', 'gateway_response' => $e->getMessage()];
        }

        $status = $data['status'] ?? 'failed';

        if ($status === 'success') {
            ContestVotes::settle($payment->reference, $data);

            return;
        }

        if (in_array($status, ['pay_offline', 'pending', 'ongoing'], true)) {
            $payment->update(['gateway_message' => 'Waiting for approval on phone']);

            return; // Paystack's webhook will confirm it.
        }

        // Needs an OTP/voucher, or failed: point the voter to the website instead.
        $payment->update(['status' => 'failed', 'gateway_message' => mb_substr((string) ($data['gateway_response'] ?? $data['display_text'] ?? $status), 0, 250)]);

        try {
            $sms->send($payment->phone, "UCC e-Vote: we could not complete your mobile money payment for {$payment->nominee->name}. Vote online instead: ".route('contests.show', $payment->contest));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
