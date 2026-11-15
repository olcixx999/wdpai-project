<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;
use Throwable;

/**
 * Renders PHP templates from templates/ into a string.
 *
 * A page (templates/pages/*.php) is rendered first, then wrapped in a layout
 * (templates/layout.php by default), which receives it as $content. Templates run inside this object, so they can call
 * $this->e() to escape output and $this->partial() to include shared pieces.
 */
final class View
{
    /** @var array<string, mixed> values available in every template (e.g. the current path) */
    private array $shared = [];

    public function __construct(private readonly string $templatesPath)
    {
    }

    public function share(string $name, mixed $value): void
    {
        $this->shared[$name] = $value;
    }

    /**
     * @param array<string, mixed> $data
     * @param string $layout template that wraps the page: 'layout' (app) or 'layout-auth' (login)
     */
    public function render(string $page, array $data = [], string $layout = 'layout'): string
    {
        $content = $this->capture('pages/' . $page, $data);

        return $this->capture($layout, [...$data, 'content' => $content]);
    }

    /** @param array<string, mixed> $data */
    public function partial(string $name, array $data = []): string
    {
        return $this->capture('partials/' . $name, $data);
    }

    /** Escapes a value for safe output in HTML text and attributes (XSS protection). */
    public function e(string|int|float|null $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** @param array<string, mixed> $data */
    private function capture(string $template, array $data): string
    {
        $file = $this->templatesPath . '/' . $template . '.php';

        if (!is_file($file)) {
            throw new RuntimeException("Template not found: {$template}");
        }

        extract([...$this->shared, ...$data], EXTR_SKIP);
        ob_start();

        try {
            require $file;
        } catch (Throwable $exception) {
            ob_end_clean();
            throw $exception;
        }

        return (string) ob_get_clean();
    }
}
