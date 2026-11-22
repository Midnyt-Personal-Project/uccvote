<?php

namespace App\Services\Sms;

class PhoneNumber
{
    /**
     * Normalise Ghanaian mobile numbers to 233XXXXXXXXX.
     * Accepts 0244123456, 244123456, +233244123456, 233 24 412 3456.
     * Only mobile ranges (02x / 05x) are returned: landlines and made-up
     * numbers (e.g. demo data) can never be sent an SMS.
     */
    public static function toGhanaMsisdn(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '00233')) {
            $digits = substr($digits, 2);
        }

        $msisdn = match (true) {
            str_starts_with($digits, '233') && strlen($digits) === 12 => $digits,
            str_starts_with($digits, '0') && strlen($digits) === 10 => '233'.substr($digits, 1),
            strlen($digits) === 9 => '233'.$digits,
            default => null,
        };

        // 233 + 2x/5x + 7 digits: Ghana mobile networks.
        return $msisdn && preg_match('/^233[25]\d{8}$/', $msisdn) ? $msisdn : null;
    }
}
