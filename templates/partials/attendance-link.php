<?php
/**
 * The attendance action for one lesson, used on the dashboard, the group page and the
 * teacher's start page. Nothing for cancelled or not yet started lessons.
 *
 * @var \App\Core\View $this
 * @var \App\Core\Formatter $format
 * @var \App\Domain\Scheduling\Lesson $lesson
 * @var \DateTimeImmutable $now
 */
if ($lesson->isCancelled() || !$lesson->hasStarted($now)) {
    return;
}
$when = $format->dayAndTime($lesson->startsAt);
?>
<?php if ($lesson->isHeld()): ?>
    <a class="btn btn--ghost" href="/lessons/<?= $this->e($lesson->id) ?>/attendance"
        aria-label="Obecność <?= $this->e($lesson->groupName) ?>, <?= $this->e($when) ?> (wpisana)">
        <span class="icon" aria-hidden="true">fact_check</span> Obecność
    </a>
<?php else: ?>
    <a class="btn btn--primary" href="/lessons/<?= $this->e($lesson->id) ?>/attendance"
        aria-label="Wpisz obecność: <?= $this->e($lesson->groupName) ?>, <?= $this->e($when) ?>">
        <span class="icon" aria-hidden="true">how_to_reg</span> Wpisz obecność
    </a>
<?php endif; ?>
