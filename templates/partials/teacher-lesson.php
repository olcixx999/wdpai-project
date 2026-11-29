<?php
/**
 * One lesson on the teacher's start page.
 *
 * @var \App\Core\View $this
 * @var \App\Domain\Scheduling\Lesson $lesson
 * @var string $when time or day and time, already formatted
 */
?>
<li class="item-list__item">
    <div>
        <p class="item-list__title"><?= $this->e($when) ?> · <?= $this->e($lesson->groupName) ?></p>
        <p class="item-list__meta">
            <span class="icon" aria-hidden="true">meeting_room</span><?= $this->e($lesson->roomName) ?>
            <span class="badge badge--<?= $this->e($lesson->status->tone()) ?>"><?= $this->e($lesson->status->label()) ?></span>
        </p>
    </div>
    <?= $this->partial('attendance-link', ['lesson' => $lesson]) ?>
</li>
