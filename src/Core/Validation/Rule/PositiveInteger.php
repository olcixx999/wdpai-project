<?php

declare(strict_types=1);

namespace App\Core\Validation\Rule;

/** A database id sent by a form: digits only, no leading zero, not too long. */
final class PositiveInteger implements Rule
{
    public function check(string $value): ?string
    {
        return preg_match('/^[1-9][0-9]{0,9}$/', $value) === 1 ? null : 'Nieprawidłowa wartość.';
    }
}
