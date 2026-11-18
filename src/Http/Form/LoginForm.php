<?php

declare(strict_types=1);

namespace App\Http\Form;

use App\Core\Http\Request;
use App\Core\Validation\Rule\Email;
use App\Core\Validation\Rule\MaxLength;
use App\Core\Validation\Rule\Required;
use App\Core\Validation\ValidationResult;
use App\Core\Validation\Validator;

/**
 * Login form rules. These only check the shape of the input (filled in, looks like an e-mail).
 * Whether the e-mail and password are correct is decided later and always answered with
 * the same generic message, so nobody can find out which accounts exist.
 */
final class LoginForm
{
    public function __construct(private readonly Validator $validator)
    {
    }

    public function validate(Request $request): ValidationResult
    {
        return $this->validator->validate(
            ['email' => $request->input('email'), 'password' => $request->input('password')],
            [
                'email' => [new Required('Podaj adres e-mail.'), new MaxLength(254), new Email()],
                // An upper limit stops absurdly long input from reaching password_verify().
                'password' => [new Required('Podaj hasło.'), new MaxLength(1024)],
            ],
        );
    }
}
