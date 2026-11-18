<?php

use App\Domain\Payments\ConfidenceLevel;

/**
 * @var \App\Core\View $this
 * @var \App\Core\Formatter $format
 * @var ConfidenceLevel|null $level active filter
 * @var array{totalCents: int, medium: int, low: int, confirmedToday: int} $summary
 * @var list<array<string, mixed>> $items see PaymentReviewService::pending()
 */
$tabs = [
    ['label' => 'Wszystkie', 'level' => null, 'count' => $summary['medium'] + $summary['low']],
    ['label' => 'Średnia pewność', 'level' => ConfidenceLevel::Medium, 'count' => $summary['medium']],
    ['label' => 'Niska pewność', 'level' => ConfidenceLevel::Low, 'count' => $summary['low']],
];
$badgeFor = static fn (ConfidenceLevel $confidence): string => match ($confidence) {
    ConfidenceLevel::High => 'badge--success',
    ConfidenceLevel::Medium => 'badge--secondary',
    ConfidenceLevel::Low => 'badge--danger',
};
?>
<header class="page-header">
    <div>
        <h1>Płatności do sprawdzenia</h1>
        <p class="page-header__subtitle">
            Przelewy, których system nie przypisał sam (np. jedna wpłata za rodzeństwo albo nieznany rachunek).
            Sprawdź proponowany podział i zatwierdź go.
        </p>
    </div>
</header>

<h2 class="visually-hidden">Podsumowanie</h2>
<ul class="stat-grid">
    <li class="stat-card">
        <span class="stat-card__label">Suma oczekująca</span>
        <span class="stat-card__icon" aria-hidden="true"><span class="icon">account_balance</span></span>
        <span class="stat-card__value"><?= $this->e($format->money($summary['totalCents'])) ?></span>
    </li>
    <li class="stat-card">
        <span class="stat-card__label">Średnia pewność</span>
        <span class="stat-card__icon" aria-hidden="true"><span class="icon">auto_awesome</span></span>
        <span class="stat-card__value"><?= $this->e($summary['medium']) ?></span>
        <span class="stat-card__note">propozycja do potwierdzenia</span>
    </li>
    <li class="stat-card stat-card--warning">
        <span class="stat-card__label">Niska pewność</span>
        <span class="stat-card__icon" aria-hidden="true"><span class="icon">warning</span></span>
        <span class="stat-card__value"><?= $this->e($summary['low']) ?></span>
        <span class="stat-card__note">wymaga ręcznej decyzji</span>
    </li>
    <li class="stat-card">
        <span class="stat-card__label">Zatwierdzone dziś</span>
        <span class="stat-card__icon" aria-hidden="true"><span class="icon">check_circle</span></span>
        <span class="stat-card__value"><?= $this->e($summary['confirmedToday']) ?></span>
    </li>
</ul>

<nav class="tabs" aria-label="Filtr pewności">
    <?php foreach ($tabs as $tab): ?>
        <a class="tabs__link" href="/payments/review<?= $tab['level'] ? '?level=' . $this->e($tab['level']->value) : '' ?>"
            <?= $tab['level'] === $level ? 'aria-current="page"' : '' ?>>
            <?= $this->e($tab['label']) ?> <span class="tabs__count">(<?= $this->e($tab['count']) ?>)</span>
        </a>
    <?php endforeach; ?>
</nav>

<?php if ($items === []): ?>
    <p class="card empty-state">Brak przelewów do sprawdzenia.</p>
<?php endif; ?>

<?php foreach ($items as $item): ?>
    <article class="card review" aria-labelledby="transfer-<?= $this->e($item['id']) ?>">
        <header class="review__header">
            <div class="person">
                <span class="avatar" aria-hidden="true"><span class="icon">account_balance</span></span>
                <div>
                    <h2 class="review__payer" id="transfer-<?= $this->e($item['id']) ?>"><?= $this->e($item['payer']) ?></h2>
                    <p class="table__sub">
                        <?= $this->e($item['account']) ?> ·
                        <time datetime="<?= $this->e($item['bookedAt']->format('Y-m-d\TH:i')) ?>">
                            <?= $this->e($format->date($item['bookedAt'])) ?>, <?= $this->e($item['bookedAt']->format('H:i')) ?>
                        </time>
                    </p>
                </div>
            </div>
            <p class="review__amount"><?= $this->e($format->money($item['amountCents'])) ?></p>
        </header>

        <div class="review__title">
            <p class="review__label">Tytuł przelewu</p>
            <p>„<?= $this->e($item['title']) ?>”</p>
        </div>

        <section class="review__proposal" aria-label="Proponowany podział">
            <div class="review__proposal-header">
                <p class="review__label">
                    <span class="icon" aria-hidden="true">auto_awesome</span> Proponowany podział
                </p>
                <span class="badge <?= $badgeFor($item['level']) ?>">
                    Pewność: <?= $this->e($item['level']->label()) ?> (<?= $this->e($item['confidence']) ?>%)
                </span>
            </div>

            <ul class="item-list">
                <?php foreach ($item['allocations'] as $allocation): ?>
                    <li class="item-list__item item-list__item--plain">
                        <div>
                            <p class="item-list__title"><?= $this->e($allocation['student']) ?></p>
                            <p class="item-list__meta"><?= $this->e($allocation['charge']) ?> · <?= $this->e($allocation['group']) ?></p>
                        </div>
                        <p class="item-list__amount"><?= $this->e($format->money($allocation['amountCents'])) ?></p>
                    </li>
                <?php endforeach; ?>
                <?php if ($item['unallocatedCents'] > 0): ?>
                    <li class="item-list__item item-list__item--plain">
                        <div>
                            <p class="item-list__title">Nadpłata</p>
                            <p class="item-list__meta">Zostaje na koncie rodziny i rozliczy kolejną opłatę.</p>
                        </div>
                        <p class="item-list__amount"><?= $this->e($format->money($item['unallocatedCents'])) ?></p>
                    </li>
                <?php endif; ?>
            </ul>

            <p class="review__rule">Reguła: <?= $this->e($item['rule']) ?></p>
        </section>

        <?php if ($item['note'] !== null): ?>
            <p class="alert <?= $item['level'] === ConfidenceLevel::Low ? 'alert--warning' : '' ?>">
                <span class="icon" aria-hidden="true"><?= $item['level'] === ConfidenceLevel::Low ? 'warning' : 'auto_awesome' ?></span>
                <span><?= $this->e($item['note']) ?></span>
            </p>
        <?php endif; ?>

        <?php /* Confirming changes data, so it is a POST form (lab 11 sends it with fetch, without reloading). */ ?>
        <form class="review__actions" method="post" action="/payments/review/<?= $this->e($item['id']) ?>/confirm">
            <button class="btn btn--primary" type="submit">
                <span class="icon" aria-hidden="true">check</span> Zatwierdź podział
            </button>
        </form>
    </article>
<?php endforeach; ?>
