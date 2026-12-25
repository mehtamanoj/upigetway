<?php

namespace App\Support;

use InvalidArgumentException;

class Money
{
    // Store decimal strings and calculate in paise to avoid float rounding in wallet operations.
    public static function paise(string|int $amount): int
    {
        if (! preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', (string) $amount)) {
            throw new InvalidArgumentException('Use a positive amount with at most two decimal places.');
        }
        [$rupees, $paise] = array_pad(explode('.', (string) $amount), 2, '');

        return ((int) $rupees * 100) + (int) str_pad($paise, 2, '0');
    }

    public static function decimal(int $paise): string
    {
        return ($paise < 0 ? '-' : '').intdiv(abs($paise), 100).'.'.str_pad((string) (abs($paise) % 100), 2, '0', STR_PAD_LEFT);
    }

    /** Accept DB sums / casts like 110.0000 and keep two decimal places. */
    public static function normalize(string|int|float|null $amount): string
    {
        if ($amount === null || $amount === '') {
            return '0.00';
        }
        if (! is_numeric($amount)) {
            throw new InvalidArgumentException('Use a positive amount with at most two decimal places.');
        }

        return number_format((float) $amount, 2, '.', '');
    }

    public static function paiseLoose(string|int|float|null $amount): int
    {
        return self::paise(self::normalize($amount));
    }

    public static function rules(int $minimum = 1): array
    {
        return ['required', 'numeric', 'min:'.$minimum, 'max:9999999999.99', 'regex:/^\d{1,10}(?:\.\d{1,2})?$/D'];
    }
}
