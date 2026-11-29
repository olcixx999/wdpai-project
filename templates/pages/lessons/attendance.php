<?php
/**
 * @var \App\Core\View $this
 * @var \App\Core\Formatter $format
 * @var \App\Domain\Scheduling\Lesson $lesson
 * @var list<\App\Domain\Attendance\AttendanceEntry> $entries
 * @var list<\App\Domain\Attendance\AttendanceStatus> $statuses
 * @var array<string, string> $old
 * @var array<string, string> $errors
 * @var string|null $blockedReason why the form is read-only, or null
 * @var string $backUrl
 */
use App\Http\Form\AttendanceForm;

$disabled = $blockedReason !== null ? ' disabled' : '';
?>
<a class="back-link" href="<?= $this->e($backUrl) ?>">← Wróć</a>

<header class="page-header">
    <div>
        <h1>Obecność</h1>
        <p class="page-header__subtitle">
            <?= $this->e($lesson->groupName) ?>, <?= $this->e($format->dayAndTime($lesson->startsAt)) ?>–<?= $this->e($format->time($lesson->endsAt)) ?>,
            <?= $this->e($lesson->roomName) ?>
        </p>
    </div>
    <span class="badge badge--<?= $this->e($lesson->status->tone()) ?>"><?= $this->e($lesson->status->label()) ?></span>
</header>

<section class="card" aria-labelledby="attendance-title">
    <div class="card__header">
        <h2 id="attendance-title">Lista uczniów <span class="badge"><?= $this->e(count($entries)) ?></span></h2>
    </div>

    <?php if ($blockedReason !== null): ?>
        <p class="alert alert--warning" role="status"><?= $this->e($blockedReason) ?></p>
    <?php endif; ?>

    <?php if ($entries === []): ?>
        <p class="empty-state">W dniu zajęć nikt nie był zapisany do tej grupy.</p>
    <?php else: ?>
        <form class="form" method="post" action="/lessons/<?= $this->e($lesson->id) ?>/attendance">
            <ul class="attendance-list">
                <?php foreach ($entries as $entry): ?>
                    <?php
                    $name = AttendanceForm::fieldName($entry->studentId);
                    $error = $errors[$name] ?? null;
                    ?>
                    <li>
                        <fieldset class="attendance-row"<?= $error !== null ? ' aria-describedby="' . $this->e($name) . '-error"' : '' ?>>
                            <legend class="attendance-row__name"><?= $this->e($entry->fullName()) ?></legend>
                            <div class="choice-group">
                                <?php foreach ($statuses as $status): ?>
                                    <label class="choice">
                                        <input type="radio" name="<?= $this->e($name) ?>" value="<?= $this->e($status->code) ?>"
                                            <?= ($old[$name] ?? '') === $status->code ? 'checked' : '' ?><?= $disabled ?>>
                                        <span><?= $this->e($status->label) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <?php if ($error !== null): ?>
                                <p class="field__error" id="<?= $this->e($name) ?>-error"><?= $this->e($error) ?></p>
                            <?php endif; ?>
                        </fieldset>
                    </li>
                <?php endforeach; ?>
            </ul>

            <?php if ($blockedReason === null): ?>
                <div class="form-actions">
                    <p class="field__hint">Nieobecność usprawiedliwiona nie jest płatna. Zapis oznacza zajęcia jako odbyte.</p>
                    <button class="btn btn--primary" type="submit" data-busy-label="Zapisywanie…">
                        <span class="icon" aria-hidden="true">check</span> Zapisz obecność
                    </button>
                </div>
            <?php endif; ?>
        </form>
    <?php endif; ?>
</section>
