<?php

declare(strict_types=1);

namespace App\Core\Validation;

/** What the Validator found: the cleaned values and an error message per invalid field. */
final class ValidationResult
{
    /**
     * @param array<string, string> $values trimmed input
     * @param array<string, string> $errors field name => first error message
     */
    public function __construct(
        public readonly array $values,
        public readonly array $errors,
    ) {
    }

    public function isValid(): bool
    {
        return $this->errors === [];
    }
}
