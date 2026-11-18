<?php

declare(strict_types=1);

namespace App\Core\Validation\Rule;

final class Required implements Rule
{
    /** The message can be changed, e.g. for a checkbox that must be ticked. */
    public function __construct(private readonly string $message = 'To pole jest wymagane.')
    {
    }

    public function check(string $value): ?string
    {
        return trim($value) === '' ? $this->message : null;
    }
}
