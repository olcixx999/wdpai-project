<?php

declare(strict_types=1);

namespace App\Http;

use App\Core\Routing\Router;
use App\Service\AuthService;

/**
 * The main menu for the logged-in user. A link is shown only if the router would let
 * this user open it, so the menu and the permissions in config/routes.php cannot disagree.
 * (Hiding a link is only for convenience: the server still checks every request.)
 */
final class Navigation
{
    private const ITEMS = [
        ['href' => '/', 'label' => 'Pulpit', 'icon' => 'dashboard'],
        ['href' => '/students', 'label' => 'Uczniowie', 'icon' => 'group'],
        ['href' => '/groups', 'label' => 'Grupy', 'icon' => 'menu_book'],
        ['href' => '/billing', 'label' => 'Rozliczenia', 'icon' => 'receipt_long'],
        ['href' => '/payments/review', 'label' => 'Płatności', 'icon' => 'payments'],
    ];

    public function __construct(
        private readonly Router $router,
        private readonly AuthService $auth,
    ) {
    }

    /** @return list<array{href: string, label: string, icon: string, active: bool}> */
    public function items(string $currentPath): array
    {
        $user = $this->auth->user();
        $items = [];

        foreach (self::ITEMS as $item) {
            if ($this->router->routeFor('GET', $item['href'])?->allows($user)) {
                $items[] = [...$item, 'active' => $this->isActive($item['href'], $currentPath)];
            }
        }

        return $items;
    }

    private function isActive(string $href, string $currentPath): bool
    {
        return $href === '/'
            ? $currentPath === '/'
            : $currentPath === $href || str_starts_with($currentPath, $href . '/');
    }
}
