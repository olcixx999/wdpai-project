<?php

declare(strict_types=1);

namespace App\Core\Validation\Rule;

final class Email implements Rule
{
    public function check(string $value): ?string
    {
        return filter_var($value, FILTER_VALIDATE_EMAIL) === false ? 'Podaj poprawny adres e-mail.' : null;
    }
}
