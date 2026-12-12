<?php

namespace App\Support;

/** Ghana mobile numbers the way the SMS gateway wants them: digits only, leading 0. */
class Phone
{
    public static function clean(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);
        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '233') && strlen($digits) >= 12) {
            return '0' . substr($digits, 3);
        }

        return strlen($digits) === 9 ? '0' . $digits : $digits;
    }

    /** A Ghana mobile number after cleaning: 10 digits starting with 0 (e.g. 0241234567). */
    public static function isValid(?string $phone): bool
    {
        return (bool) preg_match('/^0[235]\d{8}$/', (string) self::clean($phone));
    }
}
