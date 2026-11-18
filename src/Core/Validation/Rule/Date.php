<?php

declare(strict_types=1);

namespace App\Core\Validation\Rule;

use DateTimeImmutable;

/**
 * A real calendar date in the format sent by <input type="date"> (YYYY-MM-DD).
 * Optionally it must not be later than $latest (e.g. a birth date cannot be in the future).
 */
final class Date implements Rule
{
    public function __construct(private readonly ?DateTimeImmutable $latest = null)
    {
    }

    public function check(string $value): ?string
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        // Comparing back to the input rejects dates PHP would "fix", e.g. 2026-02-31 → 2026-03-03.
        if ($date === false || $date->format('Y-m-d') !== $value) {
            return 'Podaj poprawną datę.';
        }

        if ($this->latest !== null && $date > $this->latest) {
            return 'Data nie może być z przyszłości.';
        }

        return null;
    }
}
