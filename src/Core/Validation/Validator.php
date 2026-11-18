<?php

declare(strict_types=1);

namespace App\Core\Validation;

use App\Core\Validation\Rule\Required;
use App\Core\Validation\Rule\Rule;

/**
 * Checks form input against a list of rules per field.
 *
 *     $result = $validator->validate($input, [
 *         'first_name' => [new Required(), new MaxLength(100)],
 *         'email'      => [new Email()],          // optional: checked only when filled in
 *     ]);
 *
 * Rules run in order and the first failing one gives the field's message.
 * An empty field is checked only by Required: optional fields may stay empty.
 */
final class Validator
{
    /**
     * @param array<string, string|null> $input
     * @param array<string, list<Rule>> $rules
     */
    public function validate(array $input, array $rules): ValidationResult
    {
        $values = [];
        $errors = [];

        foreach ($rules as $field => $fieldRules) {
            $value = trim($input[$field] ?? '');
            $values[$field] = $value;

            foreach ($fieldRules as $rule) {
                if ($value === '' && !$rule instanceof Required) {
                    continue;
                }

                $error = $rule->check($value);

                if ($error !== null) {
                    $errors[$field] = $error;
                    break;
                }
            }
        }

        return new ValidationResult($values, $errors);
    }
}
