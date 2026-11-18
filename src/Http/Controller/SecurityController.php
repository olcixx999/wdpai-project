<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Core\Flash;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\View;
use App\Http\Form\LoginForm;

/**
 * Login page. There are no user accounts yet: lab 9 adds the real check
 * (user_account table, password_verify, session_regenerate_id).
 */
final class SecurityController extends AppController
{
    private const GENERIC_ERROR = 'Nieprawidłowy e-mail lub hasło. Sprawdź wprowadzone dane i spróbuj ponownie.';

    public function __construct(
        View $view,
        private readonly LoginForm $form,
        private readonly Flash $flash,
    ) {
        parent::__construct($view);
    }

    /** GET /login */
    public function login(Request $request): Response
    {
        $state = $this->flash->recall('login');

        return $this->render('login', [
            'pageTitle' => 'Logowanie',
            'email' => $state['email'] ?? '',
            'error' => $state['error'] ?? null,
            'errors' => $this->flash->recall('login_errors'),
        ]);
    }

    /**
     * POST /login — Post/Redirect/Get, like every form.
     * The password is never kept or sent back to the page, only the e-mail.
     */
    public function authenticate(Request $request): Response
    {
        $result = $this->form->validate($request);

        if (!$result->isValid()) {
            $this->flash->remember('login', ['email' => $result->values['email']]);
            $this->flash->remember('login_errors', $result->errors);

            return Response::redirect('/login');
        }

        // Placeholder until lab 9: a well-formed attempt still fails, always with the same message.
        $this->flash->remember('login', ['email' => $result->values['email'], 'error' => self::GENERIC_ERROR]);

        return Response::redirect('/login');
    }

    protected function layout(): string
    {
        return 'layout-auth';
    }
}
