<?php
/**
 * @var \App\Core\View $this
 * @var \App\Domain\Academics\Group $group
 */
?>
<a class="back-link" href="/groups">← Wróć do listy grup</a>

<header class="page-header">
    <div>
        <h1><?= $this->e($group->name) ?></h1>
        <p class="page-header__subtitle">Prowadzi: <?= $this->e($group->teacherName) ?></p>
    </div>
    <span class="badge badge--primary"><?= $this->e($group->level) ?></span>
</header>

<article class="card">
    <h2 class="visually-hidden">Szczegóły grupy</h2>
    <dl class="details">
        <div>
            <dt>Język</dt>
            <dd><?= $this->e($group->language) ?></dd>
        </div>
        <div>
            <dt>Poziom</dt>
            <dd><?= $this->e($group->level) ?></dd>
        </div>
        <div>
            <dt>Lektor</dt>
            <dd><?= $this->e($group->teacherName) ?></dd>
        </div>
        <div>
            <dt>Termin</dt>
            <dd><?= $this->e($group->schedule) ?></dd>
        </div>
        <div>
            <dt>Zapisani uczniowie</dt>
            <dd><?= $this->e($group->studentCount) ?> / <?= $this->e($group->capacity) ?></dd>
        </div>
        <div>
            <dt>Wolne miejsca</dt>
            <dd><?= $this->e($group->freeSeats()) ?></dd>
        </div>
    </dl>
</article>
