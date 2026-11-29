<?php

namespace App\Support;

class Money
{
    /**
     * Converts what a person types ("1.234,56", "80", "80.5") to integer cents.
     * Returns null when the text is not an amount.
     */
    public static function toCents(?string $input): ?int
    {
        $value = str_replace(['R$', ' '], '', trim((string) $input));

        if (str_contains($value, ',')) {
            $value = str_replace(',', '.', str_replace('.', '', $value));
        }

        if (preg_match('/^(\d{1,7})(?:\.(\d{1,2}))?$/', $value, $parts) !== 1) {
            return null;
        }

        return (int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
    }

    /**
     * RNF-13: "R$ 1.234,56", for texts outside Blade such as notifications.
     */
    public static function format(int $cents): string
    {
        return 'R$ '.number_format($cents / 100, 2, ',', '.');
    }

    /**
     * RN-07 and RN-20: price with the service fee, rounded half up, using integers only.
     */
    public static function withServiceFee(int $cents, ?int $feePercent = null): int
    {
        $feePercent ??= config('hospedapet.service_fee_percent');

        return intdiv($cents * (100 + $feePercent) + 50, 100);
    }
}
