<?php
/**
 * @var \App\Core\View $this
 * @var int $status
 * @var string $message
 */
?>
<section class="card empty-state">
    <h1><?= $this->e($status) ?></h1>
    <p><?= $this->e($message) ?></p>
    <p><a class="btn btn--primary" href="/">Wróć na stronę główną</a></p>
</section>
