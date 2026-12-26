<?php

declare(strict_types=1);

namespace Fulguleaf;

/**
 * Formats a stored UTC datetime using the per-language 'date_style' pattern.
 * Supported tokens (longest match first): YYYY, YY, MMMM, MMM, MM, M, DD, D,
 * JJ, J, HH, H, hh, h, mm, m, ss, s. Any other text is kept literally, so a
 * style such as "HH-mm-ss le JJ-MM-YYYY" renders as expected.
 */
class DateFormatter
{
    private const MONTHS = [
        'fr' => ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'],
        'en' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
    ];

    public static function format(?string $datetime, ?string $style = null, string $locale = 'en'): string
    {
        $value = trim((string) $datetime);
        if ($value === '') {
            return '';
        }
        try {
            $dt = new \DateTimeImmutable($value, new \DateTimeZone('UTC'));
        } catch (\Throwable) {
            return $value;
        }
        $pattern = trim((string) $style);
        if ($pattern === '') {
            $pattern = 'YYYY-MM-DD HH:mm';
        }
        $months = self::MONTHS[self::baseLocale($locale)] ?? self::MONTHS['en'];
        $monthIndex = (int) $dt->format('n') - 1;

        return (string) preg_replace_callback(
            '/YYYY|YY|MMMM|MMM|MM|M|DD|D|JJ|J|HH|H|hh|h|mm|m|ss|s/',
            static function (array $m) use ($dt, $months, $monthIndex): string {
                return match ($m[0]) {
                    'YYYY' => $dt->format('Y'),
                    'YY' => $dt->format('y'),
                    'MMMM' => $months[$monthIndex],
                    'MMM' => mb_substr($months[$monthIndex], 0, 4),
                    'MM' => $dt->format('m'),
                    'M' => $dt->format('n'),
                    'DD' => $dt->format('d'),
                    'D' => $dt->format('j'),
                    'JJ' => $dt->format('d'),
                    'J' => $dt->format('j'),
                    'HH' => $dt->format('H'),
                    'H' => $dt->format('G'),
                    'hh' => $dt->format('h'),
                    'h' => $dt->format('g'),
                    'mm' => $dt->format('i'),
                    'm' => $dt->format('i'),
                    'ss' => $dt->format('s'),
                    's' => $dt->format('s'),
                    default => $m[0],
                };
            },
            $pattern
        );
    }

    private static function baseLocale(string $locale): string
    {
        $lower = strtolower($locale);
        if (str_starts_with($lower, 'fr')) {
            return 'fr';
        }
        return 'en';
    }
}
