<?php

namespace App\Support;

use App\Events\ContestTallyUpdated;
use App\Models\ContestNominee;
use App\Models\ContestPayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Turns a confirmed payment into votes, exactly once.
 *
 * Called from the browser callback, the Paystack webhook and the USSD charge,
 * so it locks the payment row and does nothing if it was already counted.
 */
class ContestVotes
{
    /**
     * @param  array  $gateway  Paystack's transaction data (status, amount, currency).
     * @return bool  true when the payment is (now or already) paid.
     */
    public static function settle(string $reference, array $gateway): bool
    {
        $counted = null;

        $paid = DB::transaction(function () use ($reference, $gateway, &$counted) {
            $payment = ContestPayment::where('reference', $reference)->lockForUpdate()->first();

            if (! $payment) {
                Log::warning('[Contest] Payment reference not found', ['reference' => $reference]);

                return false;
            }

            if ($payment->status === 'paid') {
                return true;
            }

            $status = $gateway['status'] ?? null;

            if ($status !== 'success') {
                if (in_array($status, ['failed', 'abandoned', 'reversed'], true)) {
                    $payment->update(['status' => 'failed', 'gateway_message' => mb_substr((string) ($gateway['gateway_response'] ?? $status), 0, 250)]);
                }

                return false;
            }

            // The amount comes from our own record, never from the payer.
            if ((int) ($gateway['amount'] ?? 0) < $payment->amount || strtoupper($gateway['currency'] ?? 'GHS') !== $payment->currency) {
                $payment->update(['status' => 'failed', 'gateway_message' => 'Amount paid does not match the votes bought.']);
                Log::warning('[Contest] Amount mismatch', ['reference' => $reference, 'expected' => $payment->amount, 'got' => $gateway['amount'] ?? null]);

                return false;
            }

            $payment->update(['status' => 'paid', 'paid_at' => now(), 'gateway_message' => 'Paid']);
            ContestNominee::whereKey($payment->contest_nominee_id)->increment('votes', $payment->votes);
            $counted = $payment;

            return true;
        });

        if ($counted) {
            static::broadcast($counted);
        }

        return $paid;
    }

    protected static function broadcast(ContestPayment $payment): void
    {
        try {
            $nominee = ContestNominee::with('contest')->find($payment->contest_nominee_id);

            if (! $nominee->contest->show_tally) {
                return; // Hidden tallies stay hidden.
            }

            event(new ContestTallyUpdated($payment->contest_id, $nominee->id, (int) $nominee->votes));
        } catch (\Throwable $e) {
            report($e); // A broadcast hiccup never undoes a paid vote.
        }
    }
}
