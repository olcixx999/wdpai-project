<?php

declare(strict_types=1);

namespace App\Core\Routing;

use App\Core\Http\Request;
use App\Core\Http\Response;

/**
 * A step every request passes through before the controller (e.g. "is someone logged in?").
 * It either answers itself (redirect, exception) or calls $next to continue the chain.
 */
interface Middleware
{
    /** @param callable(Request): Response $next */
    public function process(Request $request, Route $route, callable $next): Response;
}
