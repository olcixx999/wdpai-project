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

    private const WEEKDAYS_SHORT = [1 => 'pon.', 2 => 'wt.', 3 => 'śr.', 4 => 'czw.', 5 => 'pt.', 6 => 'sob.', 7 => 'niedz.'];

    private const MONTHS = [
        1 => 'stycznia', 2 => 'lutego', 3 => 'marca', 4 => 'kwietnia', 5 => 'maja', 6 => 'czerwca',
        7 => 'lipca', 8 => 'sierpnia', 9 => 'września', 10 => 'października', 11 => 'listopada', 12 => 'grudnia',
    ];

    private const MONTHS_NOMINATIVE = [
        1 => 'styczeń', 2 => 'luty', 3 => 'marzec', 4 => 'kwiecień', 5 => 'maj', 6 => 'czerwiec',
        7 => 'lipiec', 8 => 'sierpień', 9 => 'wrzesień', 10 => 'październik', 11 => 'listopad', 12 => 'grudzień',
    ];

    /** → "październik 2026" (a billed month) */
    public function monthYear(DateTimeInterface $date): string
    {
        return self::MONTHS_NOMINATIVE[(int) $date->format('n')] . ' ' . $date->format('Y');
    }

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

    /** ISO weekday number → "pon." */
    public function weekdayShort(int $isoWeekday): string
    {
        return self::WEEKDAYS_SHORT[$isoWeekday];
    }

    /** → "16:00" */
    public function time(DateTimeInterface $moment): string
    {
        return $moment->format('H:i');
    }

    /** → "śr. 25.11, 16:00" */
    public function dayAndTime(DateTimeInterface $moment): string
    {
        return sprintf('%s %s, %s', $this->weekdayShort((int) $moment->format('N')), $moment->format('d.m'), $moment->format('H:i'));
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
