<?php
/**
 * @var \App\Core\View $this
 * @var \App\Core\Formatter $format
 * @var string $search
 * @var list<\App\Domain\Academics\Group> $groups
 */
?>
<header class="page-header">
    <div>
        <h1>Grupy</h1>
        <p class="page-header__subtitle">Grupy językowe w bieżącym semestrze.</p>
    </div>
</header>

<form class="search-bar" method="get" action="/groups" role="search">
    <div class="field">
        <label class="field__label" for="search">Szukaj grupy, języka lub lektora</label>
        <input class="input" type="search" id="search" name="search" value="<?= $this->e($search) ?>">
    </div>
    <button class="btn btn--primary" type="submit">Szukaj</button>
</form>

<?php if ($groups === []): ?>
    <p class="card empty-state">Brak grup pasujących do wyszukiwania.</p>
<?php else: ?>
    <div class="table-wrap">
        <table class="table table--stack">
            <caption>Liczba grup: <?= $this->e(count($groups)) ?></caption>
            <thead>
                <tr>
                    <th scope="col">Nazwa</th>
                    <th scope="col">Poziom</th>
                    <th scope="col">Lektor</th>
                    <th scope="col">Okres</th>
                    <th scope="col">Wolne miejsca</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($groups as $group): ?>
                    <tr>
                        <th scope="row">
                            <a class="table__link" href="/groups/<?= $this->e($group->id) ?>"><?= $this->e($group->name) ?></a>
                            <span class="table__sub"><?= $this->e($group->language) ?></span>
                        </th>
                        <td data-label="Poziom"><span class="badge badge--primary"><?= $this->e($group->level) ?></span></td>
                        <td data-label="Lektor"><?= $this->e($group->teacherName ?? 'Brak lektora') ?></td>
                        <td data-label="Okres"><?= $this->e($format->date($group->startsOn)) ?> – <?= $this->e($format->date($group->endsOn)) ?></td>
                        <td data-label="Wolne miejsca">
                            <span class="badge <?= $group->freeSeats() === 0 ? 'badge--warning' : 'badge--success' ?>">
                                <?= $group->freeSeats() === 0 ? 'Brak miejsc' : $this->e($group->freeSeats()) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
