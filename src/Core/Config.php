<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Read-only access to configuration from environment variables
 * (set by docker-compose from .env). This is the only class that reads the environment,
 * so a missing or misspelled setting fails loudly in one place.
 */
final class Config
{
    /** @param array<string, string> $values */
    public function __construct(private readonly array $values)
    {
    }

    public static function fromEnvironment(): self
    {
        return new self(getenv());
    }

    public function get(string $key, ?string $default = null): string
    {
        $value = $this->values[$key] ?? $default;

        if ($value === null) {
            throw new RuntimeException("Missing configuration value: {$key}");
        }

        return $value;
    }

    public function int(string $key, ?int $default = null): int
    {
        $value = $this->get($key, $default === null ? null : (string) $default);

        if (filter_var($value, FILTER_VALIDATE_INT) === false) {
            throw new RuntimeException("Configuration value {$key} must be an integer.");
        }

        return (int) $value;
    }

    /** Accepts 1/0, true/false, yes/no, on/off. */
    public function bool(string $key, bool $default = false): bool
    {
        $value = $this->values[$key] ?? null;

        if ($value === null) {
            return $default;
        }

        return filter_var($value, FILTER_VALIDATE_BOOL);
    }
}
