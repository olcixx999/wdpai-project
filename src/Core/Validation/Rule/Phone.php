<?php

declare(strict_types=1);

namespace App\Core\Validation\Rule;

/** 9 to 15 digits, optionally starting with + and split by spaces or dashes ("+48 500 000 011"). */
final class Phone implements Rule
{
    public function check(string $value): ?string
    {
        $digits = preg_replace('/[\s-]/', '', $value);

        return preg_match('/^\+?[0-9]{9,15}$/', (string) $digits) === 1 ? null : 'Podaj poprawny numer telefonu.';
    }
}
