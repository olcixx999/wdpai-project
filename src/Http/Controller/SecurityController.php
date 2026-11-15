<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Core\Http\Request;
use App\Core\Http\Response;

/**
 * Login page. For now it only shows the form: there are no user accounts yet.
 * Lab 9 adds the real check (user_account table, password_verify, session).
 */
final class SecurityController extends AppController
{
    public function login(Request $request): Response
    {
        return $this->showForm();
    }

    /**
     * Placeholder until lab 9: every attempt fails with the same generic message,
     * so the error state of the form can already be shown and styled.
     */
    public function authenticate(Request $request): Response
    {
        return $this->showForm(
            email: trim($request->input('email', '') ?? ''),
            error: 'Nieprawidłowy e-mail lub hasło. Sprawdź wprowadzone dane i spróbuj ponownie.',
        );
    }

    protected function layout(): string
    {
        return 'layout-auth';
    }

    private function showForm(string $email = '', ?string $error = null): Response
    {
        return $this->render('login', [
            'pageTitle' => 'Logowanie',
            'email' => $email,
            'error' => $error,
        ]);
    }
}
