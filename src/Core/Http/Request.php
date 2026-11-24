<?php

declare(strict_types=1);

namespace App\Core\Http;

/**
 * Immutable snapshot of the incoming HTTP request.
 * Controllers read input only through this object, never through superglobals,
 * which keeps them testable (a test can build a Request by hand).
 */
final class Request
{
    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $body
     * @param array<string, string> $headers lower-case names, e.g. 'accept'
     */
    public function __construct(
        private readonly string $method,
        private readonly string $path,
        private readonly array $query = [],
        private readonly array $body = [],
        private readonly array $headers = [],
        private readonly ?string $ipAddress = null,
    ) {
    }

    public static function fromGlobals(): self
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

        return new self(
            strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            is_string($path) && $path !== '' ? $path : '/',
            $_GET,
            $_POST,
            ['accept' => (string) ($_SERVER['HTTP_ACCEPT'] ?? '')],
            isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : null,
        );
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    /** Query-string value, e.g. ?search=... */
    public function query(string $key, ?string $default = null): ?string
    {
        $value = $this->query[$key] ?? $default;

        return is_string($value) ? trim($value) : $default;
    }

    /** Client address, stored in the audit log. */
    public function ipAddress(): ?string
    {
        return $this->ipAddress;
    }

    public function header(string $name): string
    {
        return $this->headers[strtolower($name)] ?? '';
    }

    /** True for fetch() calls that ask for JSON ("Accept: application/json"), false for normal page loads. */
    public function wantsJson(): bool
    {
        return str_contains($this->header('Accept'), 'application/json');
    }

    /** Form field from a POST body. */
    public function input(string $key, ?string $default = null): ?string
    {
        $value = $this->body[$key] ?? $default;

        return is_string($value) ? trim($value) : $default;
    }
}
