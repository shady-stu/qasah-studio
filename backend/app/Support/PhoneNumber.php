<?php

namespace App\Support;

class PhoneNumber
{
    /**
     * Normalize a Palestinian mobile number to E.164 (+9705[69]XXXXXXX).
     * Accepted inputs: 05XXXXXXXX, 5XXXXXXXX, +9705XXXXXXXX, 009705XXXXXXXX,
     * with optional spaces, dashes or parentheses.
     */
    public static function normalize(?string $input): ?string
    {
        if ($input === null) {
            return null;
        }

        $value = preg_replace('/[\s\-().]/u', '', trim($input));

        if ($value === null || $value === '') {
            return null;
        }

        if (str_starts_with($value, '00970')) {
            $value = '+970'.substr($value, 5);
        } elseif (str_starts_with($value, '970')) {
            $value = '+'.$value;
        } elseif (preg_match('/^05[69]\d{7}$/', $value)) {
            $value = '+970'.substr($value, 1);
        } elseif (preg_match('/^5[69]\d{7}$/', $value)) {
            $value = '+970'.$value;
        }

        return preg_match('/^\+9705[69]\d{7}$/', $value) ? $value : null;
    }

    public static function isValid(?string $input): bool
    {
        return self::normalize($input) !== null;
    }

    public static function mask(?string $phone): ?string
    {
        if (! $phone || ! preg_match('/^\+970(5[69])(\d{5})(\d{2})$/', $phone, $m)) {
            return $phone;
        }

        return '+970'.$m[1].'*****'.$m[3];
    }
}
