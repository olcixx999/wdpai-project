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

    public function __construct(private readonly Container $container)
    {
    }

    public function get(string $path, string $controller, string $action): void
    {
        $this->routes[] = new Route('GET', $path, $controller, $action);
    }

    public function post(string $path, string $controller, string $action): void
    {
        $this->routes[] = new Route('POST', $path, $controller, $action);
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

            $controller = $this->container->get($route->controller);

            // String keys become named arguments: {id} is passed to the action's $id parameter.
            return $controller->{$route->action}($request, ...$this->toIds($rawParameters));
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
