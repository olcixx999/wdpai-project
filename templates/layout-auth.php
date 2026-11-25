<?php
/**
 * Frame for pages shown before login: only the logo, no navigation or user menu.
 *
 * @var \App\Core\View $this
 * @var string $pageTitle
 * @var string $content rendered page body
 */
?>
<!doctype html>
<html lang="pl">
<head>
    <?= $this->partial('head', ['pageTitle' => $pageTitle]) ?>
</head>
<body class="auth-page">
    <a class="skip-link" href="#main">Przejdź do treści</a>
    <header class="auth-header">
        <?= $this->partial('brand', ['href' => '/login']) ?>
        <?= $this->partial('theme-toggle') ?>
    </header>

    <main id="main" tabindex="-1" class="auth-main">
        <?= $this->partial('flash') ?>
        <?= $content ?>
    </main>

    <?= $this->partial('footer') ?>
</body>
</html>
