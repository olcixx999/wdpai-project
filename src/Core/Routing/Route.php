<?php

declare(strict_types=1);

namespace App\Core\Routing;

use App\Domain\Auth\Role;
use App\Domain\Auth\User;

/**
 * One route definition, e.g. GET /groups/{id} → GroupController::show.
 *
 * The path is compiled once into a regular expression:
 *   /groups/{id}  →  ~^/groups/(?P<id>[^/]+)$~
 * The placeholder deliberately matches any segment (not only digits), so the Router
 * can tell "wrong format" (400 Bad Request) apart from "no such page" (404).
 */
final class Route
{
    private const PLACEHOLDER = '~^\{([a-zA-Z][a-zA-Z0-9]*)\}$~';

    public readonly string $regex;

    private bool $public = false;

    /** @var list<Role> empty = any logged-in user */
    private array $roles = [];

    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly string $controller,
        public readonly string $action,
    ) {
        $this->regex = $this->compile($path);
    }

    /** Open without logging in (e.g. the login page). Every other route needs a user. */
    public function public(): self
    {
        $this->public = true;

        return $this;
    }

    /** Only users with at least one of these roles may open the route. */
    public function allow(Role ...$roles): self
    {
        $this->roles = $roles;

        return $this;
    }

    public function isPublic(): bool
    {
        return $this->public;
    }

    /** The one rule for "may this user open this route?" (null = nobody logged in). */
    public function allows(?User $user): bool
    {
        if ($this->public) {
            return true;
        }

        return $user !== null && ($this->roles === [] || $user->hasAnyRole(...$this->roles));
    }

    /**
     * @return array<string, string>|null raw path parameters, or null when the path does not match
     */
    public function match(string $path): ?array
    {
        if (!preg_match($this->regex, $path, $matches)) {
            return null;
        }

        return array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
    }

    private function compile(string $path): string
    {
        $segments = array_map(
            static function (string $segment): string {
                if (preg_match(self::PLACEHOLDER, $segment, $m)) {
                    return '(?P<' . $m[1] . '>[^/]+)';
                }

                return preg_quote($segment, '~');
            },
            explode('/', $path),
        );

        return '~^' . implode('/', $segments) . '$~';
    }
}
