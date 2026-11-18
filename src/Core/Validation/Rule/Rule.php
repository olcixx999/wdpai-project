<?php

declare(strict_types=1);

namespace App\Core\Validation\Rule;

/** One check on one form value, e.g. "at most 100 characters". */
interface Rule
{
    /** @return string|null error message, or null when the value is fine */
    public function check(string $value): ?string;
}
