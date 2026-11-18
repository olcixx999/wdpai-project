<?php

declare(strict_types=1);

namespace App\Core;

/**
 * One-time messages that survive exactly one redirect ("Zapisano ucznia").
 *
 * The controller adds a message and redirects; the next page shows it once and it is gone.
 * Messages are taken only when a layout is rendered, so a page that just redirects
 * again does not swallow them.
 */
final class Flash
{
    private const KEY = '_flash';

    public function __construct(private readonly Session $session)
    {
    }

    public function success(string $message): void
    {
        $this->add('success', $message);
    }

    public function error(string $message): void
    {
        $this->add('error', $message);
    }

    /** @return list<array{type: string, message: string}> all waiting messages, removed from the session */
    public function take(): array
    {
        return $this->session->pull(self::KEY, []);
    }

    private function add(string $type, string $message): void
    {
        $messages = $this->session->get(self::KEY, []);
        $messages[] = ['type' => $type, 'message' => $message];
        $this->session->set(self::KEY, $messages);
    }
}
