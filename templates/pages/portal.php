<?php
/**
 * Start page for teachers, parents and students. Their own views (lessons, attendance,
 * payments of their children) are built in the next modules.
 *
 * @var \App\Core\View $this
 * @var \App\Domain\Auth\User $user
 */
?>
<header class="page-header">
    <div>
        <h1>Witaj, <?= $this->e($user->firstName) ?>!</h1>
        <p class="page-header__subtitle">Zalogowano jako: <?= $this->e($user->rolesLabel()) ?>.</p>
    </div>
</header>

<section class="card empty-state">
    <p>Twój panel z zajęciami, obecnościami i płatnościami jest w przygotowaniu.</p>
</section>
