<?php
/**
 * @var \App\Core\View $this
 * @var \App\Core\Formatter $format
 * @var \App\Domain\Academics\Group $group
 * @var list<\App\Domain\Scheduling\ScheduleRule> $rules
 * @var list<\App\Domain\Scheduling\Lesson> $upcoming
 */
?>
<a class="back-link" href="/groups">← Wróć do listy grup</a>

<header class="page-header">
    <div>
        <h1><?= $this->e($group->name) ?></h1>
        <p class="page-header__subtitle">Prowadzi: <?= $this->e($group->teacherName ?? 'brak lektora') ?></p>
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
            <dd><?= $this->e($group->teacherName ?? 'Brak lektora') ?></dd>
        </div>
        <div>
            <dt>Okres zajęć</dt>
            <dd><?= $this->e($format->date($group->startsOn)) ?> – <?= $this->e($format->date($group->endsOn)) ?></dd>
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

<div class="split">
    <section class="card" aria-labelledby="plan-title">
        <div class="card__header">
            <h2 id="plan-title">Plan tygodnia</h2>
        </div>
        <?php if ($rules === []): ?>
            <p class="empty-state">Grupa nie ma jeszcze planu zajęć.</p>
        <?php else: ?>
            <ul class="item-list">
                <?php foreach ($rules as $rule): ?>
                    <li class="item-list__item">
                        <p class="item-list__title"><?= $this->e($format->weekdayShort($rule->weekday)) ?> <?= $this->e($rule->startsAt) ?>–<?= $this->e($rule->endsAt) ?></p>
                        <span class="badge badge--secondary">
                            <span class="icon" aria-hidden="true">meeting_room</span><?= $this->e($rule->roomName) ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="card" aria-labelledby="upcoming-title">
        <div class="card__header">
            <h2 id="upcoming-title">Zajęcia od początku tygodnia</h2>
        </div>
        <?php if ($upcoming === []): ?>
            <p class="empty-state">Brak zaplanowanych zajęć.</p>
        <?php else: ?>
            <ul class="item-list">
                <?php foreach ($upcoming as $lesson): ?>
                    <li class="item-list__item">
                        <div>
                            <p class="item-list__title"><?= $this->e($format->dayAndTime($lesson->startsAt)) ?>–<?= $this->e($format->time($lesson->endsAt)) ?></p>
                            <p class="item-list__meta"><?= $this->e($lesson->roomName) ?> · <?= $this->e($lesson->teacherName ?? 'brak lektora') ?></p>
                        </div>
                        <span class="badge badge--<?= $this->e($lesson->status->tone()) ?>"><?= $this->e($lesson->status->label()) ?></span>
                        <div class="item-list__actions">
                            <?= $this->partial('attendance-link', ['lesson' => $lesson]) ?>
                            <?php if (!$lesson->isHeld()): ?>
                                <a class="btn btn--ghost" href="/lessons/<?= $this->e($lesson->id) ?>/edit"
                                    aria-label="Zmień zajęcia <?= $this->e($format->dayAndTime($lesson->startsAt)) ?>">Zmień</a>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
