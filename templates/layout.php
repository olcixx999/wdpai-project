<?php
/**
 * Main application frame: header with navigation, content, footer.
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
<body>
    <?= $this->partial('header') ?>

    <main id="main" tabindex="-1">
        <?= $this->partial('flash') ?>
        <?= $content ?>
    </main>

    <?= $this->partial('footer') ?>
</body>
</html>
