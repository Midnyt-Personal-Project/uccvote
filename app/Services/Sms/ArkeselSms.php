<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Arkesel SMS v2 API. The API key travels in a header, not the URL, so it
 * never ends up in proxy or access logs.
 */
class ArkeselSms
{
    public function send(string $msisdn, string $message): array
    {
        $key = config('services.arkesel.key');

        if (! $key) {
            throw new RuntimeException('ARKESEL_API_KEY is not configured.');
        }

        $response = Http::timeout(20)
            ->withHeaders(['api-key' => $key])
            ->acceptJson()
            ->post(config('services.arkesel.endpoint'), [
                'sender' => config('services.arkesel.sender_id'),
                'message' => $message,
                'recipients' => [$msisdn],
            ]);

        $body = $response->json() ?? [];

        if (! $response->successful() || ($body['status'] ?? null) !== 'success') {
            throw new RuntimeException('Arkesel rejected the SMS: '.($body['message'] ?? $response->status()));
        }

        return $body;
    }
}
