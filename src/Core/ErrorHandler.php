<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Exception\HttpException;
use App\Core\Http\Response;
use Throwable;

/**
 * The single place where exceptions become error pages.
 * Expected errors (HttpException) show their status; anything else is logged
 * and shown as a generic 500, so stack traces and SQL never reach the user.
 */
final class ErrorHandler
{
    private const MESSAGES = [
        400 => 'Nieprawidłowe żądanie.',
        404 => 'Taka strona nie istnieje.',
        405 => 'Ta metoda nie jest dozwolona dla tego adresu.',
        500 => 'Wystąpił błąd serwera. Spróbuj ponownie później.',
    ];

    public function __construct(private readonly View $view)
    {
    }

    public function handle(Throwable $exception): Response
    {
        $status = $exception instanceof HttpException ? $exception->status() : 500;

        if ($status >= 500) {
            error_log((string) $exception);
        }

        $message = self::MESSAGES[$status] ?? self::MESSAGES[500];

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
