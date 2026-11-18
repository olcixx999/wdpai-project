<?php

declare(strict_types=1);

namespace App\Core\Exception;

use App\Core\Validation\ValidationResult;

/**
 * 422 Unprocessable Entity: the request was understood, but the data breaks the rules.
 * Used by endpoints that answer with JSON (fetch, lab 11). HTML forms redirect back
 * to themselves instead (Post/Redirect/Get), so the user sees the form again.
 */
final class ValidationException extends HttpException
{
    /** @param array<string, string> $errors field name => message */
    public function __construct(private readonly array $errors)
    {
        parent::__construct(422, 'Unprocessable Entity');
    }

    public static function fromResult(ValidationResult $result): self
    {
        return new self($result->errors);
    }

    /** @return array<string, string> */
    public function errors(): array
    {
        return $this->errors;
    }
}
