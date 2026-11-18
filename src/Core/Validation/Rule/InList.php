<?php

declare(strict_types=1);

namespace App\Core\Validation\Rule;

/**
 * The value must be one of the allowed options (select fields).
 * Never trust the <option> list in the HTML: anyone can send any value.
 */
final class InList implements Rule
{
    /** @param list<string|int> $allowed */
    public function __construct(private readonly array $allowed)
    {
    }

    public function check(string $value): ?string
    {
        $allowed = array_map('strval', $this->allowed);

        return in_array($value, $allowed, true) ? null : 'Wybierz wartość z listy.';
    }
}
