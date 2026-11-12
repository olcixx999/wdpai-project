<?php
/**
 * @var \App\Core\View $this
 * @var string $currentPath shared by index.php
 */

// One navigation list. CSS shows it in the header on desktop and as a bottom bar on mobile.
$navItems = [
    ['href' => '/', 'label' => 'Pulpit', 'icon' => 'dashboard'],
    ['href' => '/students', 'label' => 'Uczniowie', 'icon' => 'group'],
    ['href' => '/groups', 'label' => 'Grupy', 'icon' => 'menu_book'],
    ['href' => '/payments/review', 'label' => 'Płatności', 'icon' => 'payments'],
];

$isActive = static fn (string $href): bool => $href === '/'
    ? $currentPath === '/'
    : $currentPath === $href || str_starts_with($currentPath, $href . '/');
?>
<a class="skip-link" href="#main">Przejdź do treści</a>
<header class="site-header">
    <div class="site-header__inner">
        <a class="brand" href="/">
            <span class="brand__logo" aria-hidden="true"><span class="icon">school</span></span>
            <span class="brand__name">Lingua<span class="brand__accent">Desk</span></span>
        </a>

        <nav class="main-nav" aria-label="Główna nawigacja">
            <ul class="main-nav__list">
                <?php foreach ($navItems as $item): ?>
                    <li>
                        <a class="main-nav__link" href="<?= $this->e($item['href']) ?>"
                            <?= $isActive($item['href']) ? 'aria-current="page"' : '' ?>>
                            <span class="icon" aria-hidden="true"><?= $this->e($item['icon']) ?></span>
                            <span><?= $this->e($item['label']) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>

        <?php /* Placeholder user until login exists (lab 9). */ ?>
        <div class="user-menu">
            <div class="user-menu__info">
                <span class="user-menu__name">Anna Nowak</span>
                <span class="user-menu__role">Sekretariat</span>
            </div>
            <span class="avatar avatar--primary" aria-hidden="true"><span class="icon">person</span></span>
            <a class="user-menu__logout" href="/login">
                <span class="icon" aria-hidden="true">logout</span>
                <span class="user-menu__logout-label">Wyloguj</span>
            </a>
        </div>
    </div>
</header>
