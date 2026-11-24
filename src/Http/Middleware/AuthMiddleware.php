<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Core\Exception\UnauthorizedException;
use App\Core\Flash;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Routing\Middleware;
use App\Core\Routing\Route;
use App\Core\Session;
use App\Service\AuthService;

/**
 * Every route needs a logged-in user unless it is marked public (secure by default:
 * forgetting to protect a new page cannot leave it open).
 */
final class AuthMiddleware implements Middleware
{
    public const INTENDED_URL = 'intended_url';

    public function __construct(
        private readonly AuthService $auth,
        private readonly Session $session,
        private readonly Flash $flash,
    ) {
    }

    public function process(Request $request, Route $route, callable $next): Response
    {
        if ($route->isPublic()) {
            return $next($request);
        }

        if ($this->auth->user() === null) {
            if ($request->wantsJson()) {
                throw new UnauthorizedException();
            }

            // After logging in, the user comes back to the page they wanted.
            if ($request->method() === 'GET') {
                $this->session->set(self::INTENDED_URL, $request->path());
            }
            $this->flash->error('Zaloguj się, aby kontynuować.');

            return Response::redirect('/login');
        }

        // Pages with personal data must not be kept in the browser cache:
        // after logout the Back button must not show them again.
        return $next($request)->withHeader('Cache-Control', 'no-store');
    }
}
