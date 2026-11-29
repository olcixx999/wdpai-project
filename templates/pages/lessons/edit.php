<?php
/**
 * @var \App\Core\View $this
 * @var \App\Core\Formatter $format
 * @var \App\Domain\Scheduling\Lesson $lesson
 * @var array<int, string> $roomOptions
 * @var array<string, string> $old
 * @var array<string, string> $errors
 * @var string $today Y-m-d, the earliest allowed new date
 */
$field = fn (string $name, string $label, array $options = []): string => $this->partial('field', [
    'name' => $name,
    'label' => $label,
    'value' => $old[$name] ?? '',
    'error' => $errors[$name] ?? null,
    ...$options,
]);
?>
<a class="back-link" href="/groups/<?= $this->e($lesson->groupId) ?>">← Wróć do grupy</a>

<header class="page-header">
    <div>
        <h1>Zmiana zajęć</h1>
        <p class="page-header__subtitle">
            <?= $this->e($lesson->groupName) ?>, <?= $this->e($format->dayAndTime($lesson->startsAt)) ?>–<?= $this->e($format->time($lesson->endsAt)) ?>.
            Zmiana dotyczy tylko tych jednych zajęć, nie planu tygodnia.
        </p>
    </div>
    <span class="badge badge--<?= $this->e($lesson->status->tone()) ?>"><?= $this->e($lesson->status->label()) ?></span>
</header>

<div class="split">
    <section class="card" aria-labelledby="move-title">
        <div class="card__header">
            <h2 id="move-title">Przenieś zajęcia</h2>
        </div>

        <?php if ($lesson->isCancelled()): ?>
            <p class="empty-state">Odwołanych zajęć nie można przenieść. Najpierw je przywróć.</p>
        <?php elseif ($lesson->isHeld()): ?>
            <p class="empty-state">Zajęcia mają już wpisaną obecność, więc zostają w tym terminie.</p>
        <?php else: ?>
            <form class="form" method="post" action="/lessons/<?= $this->e($lesson->id) ?>/move" novalidate data-validate>
                <div class="form-grid">
                    <?= $field('date', 'Nowa data', ['type' => 'date', 'required' => true, 'attrs' => ['min' => $today]]) ?>
                    <?= $field('room_id', 'Sala', ['type' => 'select', 'required' => true, 'options' => $roomOptions]) ?>
                    <?= $field('starts_at', 'Początek', ['type' => 'time', 'required' => true]) ?>
                    <?= $field('ends_at', 'Koniec', ['type' => 'time', 'required' => true]) ?>
                </div>
                <div class="form-actions">
                    <p class="field__hint">System sprawdzi, czy sala i lektor są wtedy wolni.</p>
                    <button class="btn btn--primary" type="submit" data-busy-label="Zapisywanie…">
                        <span class="icon" aria-hidden="true">check</span> Przenieś
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </section>

    <section class="card" aria-labelledby="status-title">
        <div class="card__header">
            <h2 id="status-title"><?= $lesson->isCancelled() ? 'Przywróć zajęcia' : 'Odwołaj zajęcia' ?></h2>
        </div>
        <dl class="details">
            <div><dt>Sala</dt><dd><?= $this->e($lesson->roomName) ?></dd></div>
            <div><dt>Lektor</dt><dd><?= $this->e($lesson->teacherName ?? 'Brak lektora') ?></dd></div>
        </dl>
        <?php if ($lesson->isHeld()): ?>
            <div class="card__footer">
                <p class="field__hint">Zajęcia się odbyły. Obecność można poprawić.</p>
                <?= $this->partial('attendance-link', ['lesson' => $lesson]) ?>
            </div>
        <?php else: ?>
        <form class="card__footer" method="post"
            action="/lessons/<?= $this->e($lesson->id) ?>/<?= $lesson->isCancelled() ? 'restore' : 'cancel' ?>">
            <p class="field__hint">
                <?= $lesson->isCancelled()
                    ? 'Zajęcia wrócą do planu, jeśli sala i lektor są wolni.'
                    : 'Termin zwolni się dla innych zajęć. Można to cofnąć.' ?>
            </p>
            <?php if ($lesson->isCancelled()): ?>
                <button class="btn btn--secondary" type="submit">Przywróć zajęcia</button>
            <?php else: ?>
                <button class="btn btn--danger" type="submit">Odwołaj zajęcia</button>
            <?php endif; ?>
        </form>
        <?php endif; ?>
    </section>
</div>
