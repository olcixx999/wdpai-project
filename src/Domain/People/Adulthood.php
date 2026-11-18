<?php

declare(strict_types=1);

namespace App\Domain\People;

use DateTimeImmutable;

/**
 * Age and adulthood are always calculated from the date of birth, never stored:
 * a stored "is adult" flag would silently become wrong on the 18th birthday.
 */
final class Adulthood
{
    public const AGE = 18;

    public static function ageOn(DateTimeImmutable $dateOfBirth, DateTimeImmutable $today): int
    {
        return $dateOfBirth->diff($today)->y;
    }

    public static function isAdultOn(DateTimeImmutable $dateOfBirth, DateTimeImmutable $today): bool
    {
        return self::ageOn($dateOfBirth, $today) >= self::AGE;
    }
}
