<?php

declare(strict_types=1);

namespace App\Core\Validation\Rule;

final class MaxLength implements Rule
{
    public function __construct(private readonly int $max)
    {
    }

    public function check(string $value): ?string
    {
        // mb_strlen counts characters, so "ż" is 1, not 2 bytes.
        return mb_strlen($value) > $this->max ? "Maksymalnie {$this->max} znaków." : null;
    }
}
