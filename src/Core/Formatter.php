<?php

declare(strict_types=1);

namespace App\Core;

use DateTimeInterface;

/**
 * Formats money and dates for display in Polish.
 *
 * Money is stored as integer cents everywhere (never float), so it is split into
 * złote and grosze with integer maths only. The PHP intl extension is not installed,
 * so month and weekday names are listed here; lab 14 moves them to lang/*.php.
 */
final class Formatter
{
    private const NBSP = "\u{00A0}"; // keeps "1 800,00 zł" on one line

    private const WEEKDAYS = [
        1 => 'poniedziałek', 2 => 'wtorek', 3 => 'środa', 4 => 'czwartek',
        5 => 'piątek', 6 => 'sobota', 7 => 'niedziela',
    ];

    private const MONTHS = [
        1 => 'stycznia', 2 => 'lutego', 3 => 'marca', 4 => 'kwietnia', 5 => 'maja', 6 => 'czerwca',
        7 => 'lipca', 8 => 'sierpnia', 9 => 'września', 10 => 'października', 11 => 'listopada', 12 => 'grudnia',
    ];

    /** 180000 → "1 800,00 zł" */
    public function money(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $cents = abs($cents);
        $zloty = number_format(intdiv($cents, 100), 0, ',', self::NBSP);

        return sprintf('%s%s,%02d%szł', $sign, $zloty, $cents % 100, self::NBSP);
    }

    /** "500000011" → "500 000 011"; other formats are shown as they were typed. */
    public function phone(string $phone): string
    {
        return preg_match('/^\d{9}$/', $phone) === 1 ? implode(' ', str_split($phone, 3)) : $phone;
    }

    /** → "15.11.2026" */
    public function date(DateTimeInterface $date): string
    {
        return $date->format('d.m.Y');
    }

    /** → "niedziela, 15 listopada 2026" */
    public function longDate(DateTimeInterface $date): string
    {
        return sprintf(
            '%s, %d %s %s',
            self::WEEKDAYS[(int) $date->format('N')],
            (int) $date->format('j'),
            self::MONTHS[(int) $date->format('n')],
            $date->format('Y'),
        );
    }
}
