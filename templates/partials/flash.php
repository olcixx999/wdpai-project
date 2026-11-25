<?php
/**
 * One-time messages after a redirect (e.g. "Zapisano ucznia").
 *
 * @var \App\Core\View $this
 * @var \App\Core\Flash $flash shared by index.php
 */
$messages = $flash->take();
?>
<?php if ($messages !== []): ?>
    <?php /* role="status": screen readers read the message without moving the focus. */ ?>
    <div class="flash" role="status">
        <?php foreach ($messages as $item): ?>
            <p class="alert <?= $item['type'] === 'error' ? 'alert--error' : 'alert--success' ?>">
                <span class="icon" aria-hidden="true"><?= $item['type'] === 'error' ? 'error' : 'check_circle' ?></span>
                <span><?= $this->e($item['message']) ?></span>
                <?= $this->partial('alert-close') ?>
            </p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
