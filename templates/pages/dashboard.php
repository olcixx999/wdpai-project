<?php
/**
 * @var \App\Core\View $this
 * @var \App\Core\Formatter $format shared by index.php
 * @var \DateTimeImmutable $today
 * @var array{groups: int, students: int} $stats
 * @var list<\App\Domain\Scheduling\Lesson> $lessons
 * @var list<array{payer: string, students: string, amountCents: int, dueDate: \DateTimeImmutable, daysOverdue: int}> $overdue
 * @var int $overdueTotalCents
 * @var int $toReview
 */
?>
<header class="page-header">
    <div>
        <p class="page-header__eyebrow">
            <span class="icon" aria-hidden="true">calendar_today</span>
            <time datetime="<?= $this->e($today->format('Y-m-d')) ?>"><?= $this->e($format->longDate($today)) ?></time>
        </p>
        <h1>Pulpit sekretariatu</h1>
        <p class="page-header__subtitle">Dzień dobry! Poniżej podsumowanie dzisiejszych zajęć i spraw bieżących.</p>
    </div>
    <div class="page-header__actions">
        <a class="btn btn--secondary" href="/students/new">
            <span class="icon" aria-hidden="true">add</span> Nowy uczeń
        </a>
        <a class="btn btn--primary" href="/payments/review">
            <span class="icon" aria-hidden="true">payments</span> Sprawdź płatności
        </a>
    </div>
</header>

<h2 class="visually-hidden">Podsumowanie</h2>
<ul class="stat-grid">
    <li class="stat-card">
        <span class="stat-card__label">Aktywni uczniowie</span>
        <span class="stat-card__icon" aria-hidden="true"><span class="icon">group</span></span>
        <span class="stat-card__value"><?= $this->e($stats['students']) ?></span>
        <span class="stat-card__note">w <?= $this->e($stats['groups']) ?> grupach językowych</span>
    </li>
    <li class="stat-card">
        <span class="stat-card__label">Grupy</span>
        <span class="stat-card__icon" aria-hidden="true"><span class="icon">menu_book</span></span>
        <span class="stat-card__value"><?= $this->e($stats['groups']) ?></span>
        <span class="stat-card__note"><a href="/groups">Lista grup</a></span>
    </li>
    <li class="stat-card">
        <span class="stat-card__label">Zajęcia dziś</span>
        <span class="stat-card__icon" aria-hidden="true"><span class="icon">schedule</span></span>
        <span class="stat-card__value"><?= $this->e(count($lessons)) ?></span>
        <span class="stat-card__note">
            <?= $lessons === [] ? 'brak zajęć' : 'pierwsze o ' . $this->e($format->time($lessons[0]->startsAt)) ?>
        </span>
    </li>
    <li class="stat-card stat-card--warning">
        <span class="stat-card__label">Płatności do sprawdzenia</span>
        <span class="stat-card__icon" aria-hidden="true"><span class="icon">warning</span></span>
        <span class="stat-card__value"><?= $this->e($toReview) ?></span>
        <span class="stat-card__note"><a href="/payments/review">Przejdź do kolejki</a></span>
    </li>
</ul>

<div class="split">
    <section class="card" aria-labelledby="lessons-title">
        <div class="card__header">
            <h2 id="lessons-title">Dzisiejsze zajęcia <span class="badge"><?= $this->e(count($lessons)) ?></span></h2>
        </div>

        <?php if ($lessons === []): ?>
            <p class="empty-state">Dziś nie ma zajęć.</p>
        <?php else: ?>
            <table class="table table--stack">
                <thead>
                    <tr>
                        <th scope="col">Godzina</th>
                        <th scope="col">Grupa</th>
                        <th scope="col">Sala</th>
                        <th scope="col">Lektor</th>
                        <th scope="col"><span class="visually-hidden">Obecność</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lessons as $lesson): ?>
                        <tr>
                            <th scope="row">
                                <?= $this->e($format->time($lesson->startsAt)) ?>–<?= $this->e($format->time($lesson->endsAt)) ?>
                                <?php if ($lesson->isCancelled()): ?>
                                    <span class="badge badge--danger"><?= $this->e($lesson->status->label()) ?></span>
                                <?php endif; ?>
                            </th>
                            <td data-label="Grupa">
                                <a class="table__link" href="/groups/<?= $this->e($lesson->groupId) ?>"><?= $this->e($lesson->groupName) ?></a>
                            </td>
                            <td data-label="Sala">
                                <span class="badge badge--secondary">
                                    <span class="icon" aria-hidden="true">meeting_room</span><?= $this->e($lesson->roomName) ?>
                                </span>
                            </td>
                            <td data-label="Lektor"><?= $this->e($lesson->teacherName ?? 'Brak lektora') ?></td>
                            <td><?= $this->partial('attendance-link', ['lesson' => $lesson]) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <section class="card" aria-labelledby="overdue-title">
        <div class="card__header">
            <h2 id="overdue-title">Zaległe płatności <span class="badge badge--warning"><?= $this->e(count($overdue)) ?></span></h2>
        </div>

        <?php if ($overdue === []): ?>
            <p class="empty-state">Brak zaległości.</p>
        <?php else: ?>
            <ul class="item-list">
                <?php foreach ($overdue as $payment): ?>
                    <li class="item-list__item">
                        <div>
                            <p class="item-list__title"><?= $this->e($payment['payer']) ?></p>
                            <p class="item-list__meta">Za: <?= $this->e($payment['students']) ?></p>
                            <p class="item-list__meta">
                                <span class="badge badge--warning">
                                    <?= $this->e($payment['daysOverdue']) ?> <?= $payment['daysOverdue'] === 1 ? 'dzień' : 'dni' ?> po terminie
                                </span>
                                Termin: <time datetime="<?= $this->e($payment['dueDate']->format('Y-m-d')) ?>"><?= $this->e($format->date($payment['dueDate'])) ?></time>
                            </p>
                        </div>
                        <p class="item-list__amount"><?= $this->e($format->money($payment['amountCents'])) ?></p>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <div class="card__footer">
            <p>Suma zaległości: <strong><?= $this->e($format->money($overdueTotalCents)) ?></strong></p>
        </div>
    </section>
</div>
