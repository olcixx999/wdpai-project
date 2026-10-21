<?php
/**
 * @var \App\Core\View $this
 * @var string $pageTitle
 * @var string $content rendered page body
 */
?>
<!doctype html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $this->e($pageTitle) ?> · Szkoła językowa</title>
</head>
<body>
    <?= $this->partial('header') ?>

    <main id="main">
        <?= $content ?>
    </main>

    <?= $this->partial('footer') ?>
</body>
</html>
