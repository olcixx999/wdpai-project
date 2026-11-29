<?php
/**
 * Start page of a teacher: only their own lessons, so they can take attendance.
 *
 * @var \App\Core\View $this
 * @var \App\Core\Formatter $format
 * @var \App\Domain\Auth\User $user
 * @var \DateTimeImmutable $today
 * @var list<\App\Domain\Scheduling\Lesson> $lessons today's lessons
 * @var list<\App\Domain\Scheduling\Lesson> $awaiting started lessons without attendance
 */
$lessonItem = fn (\App\Domain\Scheduling\Lesson $lesson, string $when): string => $this->partial('teacher-lesson', [
    'lesson' => $lesson,
    'when' => $when,
]);
?>
<header class="page-header">
    <div>
        <h1>Witaj, <?= $this->e($user->firstName) ?>!</h1>
        <p class="page-header__subtitle"><?= $this->e(ucfirst($format->longDate($today))) ?></p>
    </div>
</header>

<div class="split">
    <section class="card" aria-labelledby="today-title">
        <div class="card__header">
            <h2 id="today-title">Moje zajęcia dziś <span class="badge"><?= $this->e(count($lessons)) ?></span></h2>
        </div>
        <?php if ($lessons === []): ?>
            <p class="empty-state">Dziś nie masz zajęć.</p>
        <?php else: ?>
            <ul class="item-list">
                <?php foreach ($lessons as $lesson): ?>
                    <?= $lessonItem($lesson, $format->time($lesson->startsAt) . '–' . $format->time($lesson->endsAt)) ?>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="card" aria-labelledby="awaiting-title">
        <div class="card__header">
            <h2 id="awaiting-title">Obecność do uzupełnienia <span class="badge badge--warning"><?= $this->e(count($awaiting)) ?></span></h2>
        </div>
        <?php if ($awaiting === []): ?>
            <p class="empty-state">Wszystkie obecności są wpisane.</p>
        <?php else: ?>
            <ul class="item-list">
                <?php foreach ($awaiting as $lesson): ?>
                    <?= $lessonItem($lesson, $format->dayAndTime($lesson->startsAt)) ?>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
