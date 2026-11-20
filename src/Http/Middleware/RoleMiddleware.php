<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Core\Exception\ForbiddenException;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Routing\Middleware;
use App\Core\Routing\Route;
use App\Service\AuthService;

/**
 * Checks the roles a route allows. Runs after AuthMiddleware, so a user is present.
 * The roles come from the database (AuthService), never from anything the browser sends.
 */
final class RoleMiddleware implements Middleware
{
    public function __construct(private readonly AuthService $auth)
    {
    }

    public function process(Request $request, Route $route, callable $next): Response
    {
        $allowed = $route->allowedRoles();
        $user = $this->auth->user();

        if ($allowed !== [] && ($user === null || !$user->hasAnyRole(...$allowed))) {
            throw new ForbiddenException();
        }

        return $next($request);
    }
}
