<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Core\Flash;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\View;
use App\Http\Form\LoginForm;
use App\Service\AuthService;

/** Login page and the login check. */
final class SecurityController extends AppController
{
    private const GENERIC_ERROR = 'Nieprawidłowy e-mail lub hasło. Sprawdź wprowadzone dane i spróbuj ponownie.';

    public function __construct(
        View $view,
        private readonly LoginForm $form,
        private readonly Flash $flash,
        private readonly AuthService $auth,
    ) {
        parent::__construct($view);
    }

    /** GET /login */
    public function login(Request $request): Response
    {
        if ($this->auth->user() !== null) {
            return Response::redirect('/');
        }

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

        $user = $this->auth->attempt($result->values['email'], $result->values['password'], $request->ipAddress());

        if ($user === null) {
            // The same message for a wrong e-mail, a wrong password and a switched-off account.
            $this->flash->remember('login', ['email' => $result->values['email'], 'error' => self::GENERIC_ERROR]);

            return Response::redirect('/login');
        }

        $this->flash->success("Witaj, {$user->firstName}!");

        return Response::redirect('/');
    }

    protected function layout(): string
    {
        return 'layout-auth';
    }
}
