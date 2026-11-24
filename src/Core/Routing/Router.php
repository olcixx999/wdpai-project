<?php

declare(strict_types=1);

namespace App\Core\Routing;

use App\Core\Container;
use App\Core\Exception\BadRequestException;
use App\Core\Exception\MethodNotAllowedException;
use App\Core\Exception\NotFoundException;
use App\Core\Http\Request;
use App\Core\Http\Response;

/**
 * Maps "HTTP method + path" to a controller action.
 *
 * Every path parameter in this app is a database id, so each one must be a positive
 * integer; anything else (/groups/abc, /groups/0) is a 400, not a 404.
 */
final class Router
{
    /** @var list<Route> */
    private array $routes = [];

    /** @var list<Middleware> run in this order before every controller */
    private array $middleware = [];

    public function __construct(private readonly Container $container)
    {
    }

    public function addMiddleware(Middleware $middleware): void
    {
        $this->middleware[] = $middleware;
    }

    public function get(string $path, string $controller, string $action): Route
    {
        return $this->routes[] = new Route('GET', $path, $controller, $action);
    }

    public function post(string $path, string $controller, string $action): Route
    {
        return $this->routes[] = new Route('POST', $path, $controller, $action);
    }

    /** The route for an exact path without parameters, e.g. to check permissions for a menu link. */
    public function routeFor(string $method, string $path): ?Route
    {
        foreach ($this->routes as $route) {
            if ($route->method === $method && $route->match($path) === []) {
                return $route;
            }
        }

        return null;
    }

    public function dispatch(Request $request): Response
    {
        $path = $this->normalize($request->path());
        $pathMatchedOtherMethod = false;

        foreach ($this->routes as $route) {
            $rawParameters = $route->match($path);

            if ($rawParameters === null) {
                continue;
            }

            if ($route->method !== $request->method()) {
                $pathMatchedOtherMethod = true;
                continue;
            }

            $ids = $this->toIds($rawParameters);

            // The controller is the innermost step; each middleware wraps the one after it.
            $handler = function (Request $request) use ($route, $ids): Response {
                $controller = $this->container->get($route->controller);

                // String keys become named arguments: {id} is passed to the action's $id parameter.
                return $controller->{$route->action}($request, ...$ids);
            };

            foreach (array_reverse($this->middleware) as $middleware) {
                $next = $handler;
                $handler = static fn (Request $request): Response => $middleware->process($request, $route, $next);
            }

            return $handler($request);
        }

        if ($pathMatchedOtherMethod) {
            throw new MethodNotAllowedException();
        }

        throw new NotFoundException();
    }

    /** "/groups/" and "/groups" are the same page. */
    private function normalize(string $path): string
    {
        return $path === '/' ? $path : rtrim($path, '/');
    }

    /**
     * @param array<string, string> $rawParameters
     * @return array<string, int>
     */
    private function toIds(array $rawParameters): array
    {
        $ids = [];

        foreach ($rawParameters as $name => $value) {
            if (!preg_match('/^[1-9][0-9]{0,17}$/', $value)) {
                throw new BadRequestException("Parameter '{$name}' must be a positive integer.");
            }

            $ids[$name] = (int) $value;
        }

        return $ids;
    }
}
