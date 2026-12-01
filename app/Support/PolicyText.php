<?php

namespace App\Support;

/**
 * Fills the institutional pages (help center, cancellation, host resources) with the values of
 * config/hospedapet.php, so the texts follow the rules the system applies.
 */
class PolicyText
{
    /**
     * @param  array<int|string, mixed>|string  $text  a translation line or a list of them
     * @return array<int|string, mixed>|string
     */
    public static function fill(array|string $text): array|string
    {
        if (is_array($text)) {
            return array_map(self::fill(...), $text);
        }

        return strtr($text, self::values());
    }

    /**
     * @return array<string, string>
     */
    private static function values(): array
    {
        $config = config('hospedapet');

        return [
            ':late_refund_percent' => (string) $config['late_refund_percent'],
            ':full_refund_hours' => (string) $config['full_refund_hours'],
            ':penalty_percent' => (string) $config['interruption_penalty_percent'],
            ':response_hours' => (string) $config['response_hours'],
            ':payment_hours' => (string) $config['payment_hours'],
            ':release_hours' => (string) $config['release_hours'],
            ':max_photos' => (string) $config['listing_photos_max'],
            ':max_nights' => (string) $config['max_nights'],
            ':photo_mb' => (string) intdiv($config['photo_max_kilobytes'], 1024),
            ':fee' => (string) $config['service_fee_percent'],
        ];
    }
}
