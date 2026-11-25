<?php

declare(strict_types=1);

namespace App\Core\Validation\Rule;

use DateTimeImmutable;

/**
 * A real calendar date in the format sent by <input type="date"> (YYYY-MM-DD).
 * Optionally it must not be later than $latest (a birth date cannot be in the future)
 * or earlier than $earliest (a lesson cannot be moved into the past).
 */
final class Date implements Rule
{
    public function __construct(
        private readonly ?DateTimeImmutable $latest = null,
        private readonly ?DateTimeImmutable $earliest = null,
    ) {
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

        if ($this->earliest !== null && $date < $this->earliest->setTime(0, 0)) {
            return 'Data nie może być z przeszłości.';
        }

        return null;
    }
}
