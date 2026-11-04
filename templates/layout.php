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
    <title><?= $this->e($pageTitle) ?> · LinguaDesk</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="/assets/css/tokens.css">
    <link rel="stylesheet" href="/assets/css/base.css">
</head>
<body>
    <?= $this->partial('header') ?>

    <main id="main">
        <?= $content ?>
    </main>

    <?= $this->partial('footer') ?>
</body>
</html>
