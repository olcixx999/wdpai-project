<?php

declare(strict_types=1);

namespace App\Core\Validation\Rule;

/** A clock time in the format sent by <input type="time">: "16:00". */
final class Time implements Rule
{
    public function check(string $value): ?string
    {
        return preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $value) === 1 ? null : 'Podaj poprawną godzinę.';
    }
}
