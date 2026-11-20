<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Exception\HttpException;
use App\Core\Exception\ValidationException;
use App\Core\Http\Request;
use App\Core\Http\Response;
use Throwable;

/**
 * The single place where exceptions become error responses.
 * Expected errors (HttpException) show their status; anything else is logged
 * and shown as a generic 500, so stack traces and SQL never reach the user.
 * A browser gets an HTML page; a fetch() call that asks for JSON gets JSON.
 */
final class ErrorHandler
{
    private const MESSAGES = [
        400 => 'Nieprawidłowe żądanie.',
        401 => 'Musisz się zalogować.',
        403 => 'Nie masz uprawnień do tej strony.',
        404 => 'Taka strona nie istnieje.',
        405 => 'Ta metoda nie jest dozwolona dla tego adresu.',
        422 => 'Przesłane dane są niepoprawne.',
        500 => 'Wystąpił błąd serwera. Spróbuj ponownie później.',
    ];

    public function __construct(private readonly View $view)
    {
    }

    public function handle(Throwable $exception, Request $request): Response
    {
        $status = $exception instanceof HttpException ? $exception->status() : 500;

        if ($status >= 500) {
            error_log((string) $exception);
        }

        $message = self::MESSAGES[$status] ?? self::MESSAGES[500];

        if ($request->wantsJson()) {
            // Field errors let the page show each message next to its field without reloading.
            $errors = $exception instanceof ValidationException ? $exception->errors() : [];

            return Response::json(['error' => $message, 'errors' => $errors], $status);
        }

        return new Response(
            $this->view->render('error', [
                'pageTitle' => (string) $status,
                'status' => $status,
                'message' => $message,
            ]),
            $status,
        );
    }
}
