<?php
/**
 * @var \App\Core\View $this
 * @var \App\Core\Formatter $format
 * @var \App\Domain\Billing\BillingPeriod $period
 * @var \App\Domain\Billing\BillingRun $run
 * @var list<\App\Domain\Billing\ChargeLine> $charges
 */
$monthName = $format->monthYear($period->firstDay);
?>
<header class="page-header">
    <div>
        <h1>Rozliczenia</h1>
        <p class="page-header__subtitle">
            Opłaty nalicza się po zakończeniu miesiąca: za zajęcia, na których uczeń był, spóźnił się
            lub był nieobecny bez usprawiedliwienia. Termin płatności: <?= $this->e($period::DUE_DAY) ?>. dzień kolejnego miesiąca.
        </p>
    </div>
</header>

<form class="search-bar" method="get" action="/billing">
    <div class="field">
        <label class="field__label" for="month">Miesiąc</label>
        <input class="input" type="month" id="month" name="month" value="<?= $this->e($period->key()) ?>" required>
    </div>
    <button class="btn btn--secondary" type="submit">Pokaż</button>
</form>

<section class="card" aria-labelledby="preview-title">
    <div class="card__header">
        <h2 id="preview-title">Do naliczenia: <?= $this->e($monthName) ?> <span class="badge"><?= $this->e(count($run->proposals)) ?></span></h2>
    </div>

    <?php if ($run->blockers !== []): ?>
        <div class="alert alert--warning" role="status">
            <span class="icon" aria-hidden="true">warning</span>
            <div>
                <p class="alert__title">Tego miesiąca nie można jeszcze rozliczyć</p>
                <ul>
                    <?php foreach ($run->blockers as $blocker): ?>
                        <li><?= $this->e($blocker) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($run->proposals === []): ?>
        <p class="empty-state">
            <?= $run->alreadyBilled > 0 ? 'Wszystkie opłaty za ten miesiąc są już naliczone.' : 'Brak opłat do naliczenia.' ?>
        </p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table table--stack">
                <thead>
                    <tr>
                        <th scope="col">Uczeń</th>
                        <th scope="col">Grupa</th>
                        <th scope="col" class="table__num">Zajęcia</th>
                        <th scope="col" class="table__num">Cena</th>
                        <th scope="col" class="table__num">Rabat</th>
                        <th scope="col" class="table__num">Kwota</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($run->proposals as $proposal): ?>
                        <tr>
                            <th scope="row"><?= $this->e($proposal->basis->studentName) ?></th>
                            <td data-label="Grupa"><?= $this->e($proposal->basis->groupName) ?></td>
                            <td data-label="Zajęcia" class="table__num"><?= $this->e($proposal->lessonsBilled) ?></td>
                            <td data-label="Cena" class="table__num table__nowrap"><?= $this->e($format->money($proposal->basis->unitPrice->cents)) ?></td>
                            <td data-label="Rabat" class="table__num table__nowrap">
                                <?= $proposal->discount->isZero() ? '—' : $this->e($format->money(-$proposal->discount->cents)) ?>
                            </td>
                            <td data-label="Kwota" class="table__num table__nowrap"><strong><?= $this->e($format->money($proposal->amount->cents)) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <?php if ($run->canGenerate()): ?>
        <form class="card__footer" method="post" action="/billing/generate">
            <input type="hidden" name="month" value="<?= $this->e($period->key()) ?>">
            <p>Razem: <strong><?= $this->e($format->money($run->totalCents())) ?></strong></p>
            <button class="btn btn--primary" type="submit" data-busy-label="Naliczanie…">
                <span class="icon" aria-hidden="true">receipt_long</span> Nalicz opłaty (<?= $this->e(count($run->proposals)) ?>)
            </button>
        </form>
    <?php endif; ?>
</section>

<section class="card" aria-labelledby="charges-title">
    <div class="card__header">
        <h2 id="charges-title">Naliczone opłaty <span class="badge"><?= $this->e(count($charges)) ?></span></h2>
    </div>

    <?php if ($charges === []): ?>
        <p class="empty-state">Za ten miesiąc nie naliczono jeszcze opłat.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table table--stack">
                <thead>
                    <tr>
                        <th scope="col">Numer</th>
                        <th scope="col">Płatnik</th>
                        <th scope="col">Uczeń i grupa</th>
                        <th scope="col">Termin</th>
                        <th scope="col" class="table__num">Kwota</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($charges as $charge): ?>
                        <tr>
                            <th scope="row"><?= $this->e($charge->reference) ?></th>
                            <td data-label="Płatnik"><?= $this->e($charge->payerName) ?></td>
                            <td data-label="Uczeń i grupa">
                                <?= $this->e($charge->studentName) ?>
                                <span class="table__sub"><?= $this->e($charge->groupName) ?>, zajęcia: <?= $this->e($charge->lessonsBilled) ?></span>
                            </td>
                            <td data-label="Termin" class="table__nowrap">
                                <time datetime="<?= $this->e($charge->dueDate->format('Y-m-d')) ?>"><?= $this->e($format->date($charge->dueDate)) ?></time>
                            </td>
                            <td data-label="Kwota" class="table__num table__nowrap"><?= $this->e($format->money($charge->amountCents)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
