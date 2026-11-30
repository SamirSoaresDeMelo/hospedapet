<?php

namespace App\Support;

/**
 * Converts between the pt-BR text of the screens (RNF-13) and the format used internally.
 */
class LocalDateTime
{
    private const TYPED = '/^(\d{2})\/(\d{2})\/(\d{4}) ([01]\d|2[0-3]):([0-5]\d)$/';

    private const ISO = '/^(\d{4})-(\d{2})-(\d{2})T(\d{2}:\d{2})$/';

    /**
     * "05/12/2026 10:00" becomes "2026-12-05T10:00". Anything else, including dates that do not
     * exist, is returned as it came, for the validation to refuse.
     */
    public static function fromTyped(string $value): string
    {
        if (preg_match(self::TYPED, trim($value), $parts) !== 1) {
            return $value;
        }

        [, $day, $month, $year, $hour, $minute] = $parts;

        return checkdate((int) $month, (int) $day, (int) $year) ? "{$year}-{$month}-{$day}T{$hour}:{$minute}" : $value;
    }

    /**
     * The day of a moment sent as "2026-12-05T12:00" or typed as "05/12/2026 12:00", as "2026-12-05".
     */
    public static function day(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : '';

        if (preg_match('/^(\d{4}-\d{2}-\d{2})T/', $value, $iso) === 1) {
            return $iso[1];
        }

        return preg_match('/^(\d{2})\/(\d{2})\/(\d{4})/', $value, $typed) === 1 ? "{$typed[3]}-{$typed[2]}-{$typed[1]}" : null;
    }

    /**
     * The time of a moment in either format, as "14:00".
     */
    public static function time(mixed $value): ?string
    {
        return is_string($value) && preg_match('/(?:T| )([01]\d|2[0-3]):([0-5]\d)$/', trim($value), $parts) === 1 ? "{$parts[1]}:{$parts[2]}" : null;
    }

    public static function toTyped(?string $value): string
    {
        return preg_match(self::ISO, (string) $value, $parts) === 1
            ? "{$parts[3]}/{$parts[2]}/{$parts[1]} {$parts[4]}"
            : (string) $value;
    }
}
