<?php
/**
 * @var \App\Core\View $this
 * @var string $currentPath shared by index.php
 * @var \App\Service\AuthService $auth shared by index.php
 * @var \App\Http\Navigation $navigation shared by index.php
 */
$user = $auth->user();
// One navigation list, only with links this user may open.
// CSS shows it in the header on desktop and as a bottom bar on mobile.
$navItems = $user !== null ? $navigation->items($currentPath) : [];
?>
<a class="skip-link" href="#main">Przejdź do treści</a>
<header class="site-header">
    <div class="site-header__inner">
        <?= $this->partial('brand', ['href' => '/']) ?>

        <?php if ($navItems !== []): ?>
        <nav class="main-nav" aria-label="Główna nawigacja">
            <ul class="main-nav__list">
                <?php foreach ($navItems as $item): ?>
                    <li>
                        <a class="main-nav__link" href="<?= $this->e($item['href']) ?>"
                            <?= $item['active'] ? 'aria-current="page"' : '' ?>>
                            <span class="icon" aria-hidden="true"><?= $this->e($item['icon']) ?></span>
                            <span><?= $this->e($item['label']) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
        <?php endif; ?>

        <div class="user-menu">
            <?= $this->partial('theme-toggle') ?>
            <?php if ($user !== null): ?>
                <div class="user-menu__info">
                    <span class="user-menu__name"><?= $this->e($user->fullName()) ?></span>
                    <span class="user-menu__role"><?= $this->e($user->rolesLabel()) ?></span>
                </div>
                <span class="avatar avatar--primary" aria-hidden="true"><?= $this->e($user->initials()) ?></span>
                <form class="user-menu__logout-form" method="post" action="/logout">
                    <button class="user-menu__logout" type="submit">
                        <span class="icon" aria-hidden="true">logout</span>
                        <span class="user-menu__logout-label">Wyloguj</span>
                    </button>
                </form>
            <?php else: ?>
                <a class="btn btn--primary" href="/login">Zaloguj się</a>
            <?php endif; ?>
        </div>
    </div>
</header>
