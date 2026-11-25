<?php

declare(strict_types=1);

namespace App\Core\Validation\Rule;

final class MinLength implements Rule
{
    public function __construct(private readonly int $min)
    {
    }

    public function check(string $value): ?string
    {
        return mb_strlen($value) < $this->min ? "Wpisz co najmniej {$this->min} znaki." : null;
    }
}
