<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Core\Http\Response;
use App\Core\View;

/**
 * Shared base for HTML controllers. Controllers stay thin:
 * read the Request, call a service, return a Response.
 */
abstract class AppController
{
    public function __construct(protected readonly View $view)
    {
    }

    /** @param array<string, mixed> $data */
    protected function render(string $page, array $data = [], int $status = 200): Response
    {
        return new Response($this->view->render($page, $data), $status);
    }
}
