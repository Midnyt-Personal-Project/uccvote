<?php

namespace App\Services\Payments;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Minimal Paystack client: hosted checkout for the website, direct mobile
 * money charge for USSD, verification and webhook signature checks.
 * Amounts are in pesewas (GH₵ 1 = 100).
 */
class Paystack
{
    public function configured(): bool
    {
        return filled(config('services.paystack.secret_key'));
    }

    /** Fake mode lets the whole flow be tried locally without real money. */
    public function fake(): bool
    {
        return (bool) config('services.paystack.fake') && app()->environment('local', 'testing');
    }

    protected function http(): PendingRequest
    {
        if (! $this->configured()) {
            throw new RuntimeException('Online payment is not set up yet (PAYSTACK_SECRET_KEY is empty).');
        }

        return Http::baseUrl(config('services.paystack.base_url'))
            ->withToken(config('services.paystack.secret_key'))
            ->acceptJson()->asJson()->timeout(30);
    }

    /** Start a hosted checkout. Returns the URL to send the payer to. */
    public function initialize(string $email, int $amount, string $reference, string $callbackUrl, array $metadata = []): string
    {
        $response = $this->http()->post('/transaction/initialize', [
            'email' => $email,
            'amount' => $amount,
            'currency' => 'GHS',
            'reference' => $reference,
            'callback_url' => $callbackUrl,
            'channels' => ['mobile_money', 'card'],
            'metadata' => $metadata,
        ]);

        $url = $response->json('data.authorization_url');

        if (! $response->successful() || ! $url) {
            throw new RuntimeException('Payment could not start: '.($response->json('message') ?? 'HTTP '.$response->status()));
        }

        return $url;
    }

    /** Ask the payer's phone to approve a mobile money payment. Returns Paystack's data block. */
    public function chargeMobileMoney(string $email, int $amount, string $reference, string $phone, string $provider, array $metadata = []): array
    {
        $response = $this->http()->post('/charge', [
            'email' => $email,
            'amount' => $amount,
            'currency' => 'GHS',
            'reference' => $reference,
            'mobile_money' => ['phone' => $phone, 'provider' => $provider],
            'metadata' => $metadata,
        ]);

        if (! $response->successful() && ! $response->json('data')) {
            throw new RuntimeException('Mobile money charge failed: '.($response->json('message') ?? 'HTTP '.$response->status()));
        }

        return (array) $response->json('data');
    }

    /** Look the transaction up on Paystack (never trust the browser's word for it). */
    public function verify(string $reference): array
    {
        $response = $this->http()->get('/transaction/verify/'.rawurlencode($reference));

        if (! $response->successful()) {
            throw new RuntimeException('Payment could not be verified: '.($response->json('message') ?? 'HTTP '.$response->status()));
        }

        return (array) $response->json('data');
    }

    public function validSignature(string $payload, ?string $signature): bool
    {
        $secret = (string) config('services.paystack.secret_key');

        return $secret !== '' && filled($signature)
            && hash_equals(hash_hmac('sha512', $payload, $secret), (string) $signature);
    }

    /** Paystack mobile money provider code for a USSD network name. */
    public static function providerFor(?string $network): ?string
    {
        $n = strtoupper((string) $network);

        return match (true) {
            str_contains($n, 'MTN') => 'mtn',
            str_contains($n, 'VODA'), str_contains($n, 'TELECEL') => 'vod',
            str_contains($n, 'AIRTEL'), str_contains($n, 'TIGO'), $n === 'AT' => 'atl',
            default => null,
        };
    }
}
