<?php

namespace App\Support;

class PelangganPhone
{
    public static function normalize(mixed $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        if (is_float($phone) || is_int($phone)) {
            $phone = sprintf('%.0f', $phone);
        }

        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '62')) {
            $digits = '0'.substr($digits, 2);
        }

        if (! str_starts_with($digits, '0')) {
            $digits = '0'.$digits;
        }

        return $digits;
    }
}
