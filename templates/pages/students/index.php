<?php
/**
 * @var \App\Core\View $this
 * @var \App\Core\Formatter $format
 * @var string $search
 * @var int|null $groupId
 * @var list<\App\Domain\Academics\Group> $groups for the filter
 * @var list<\App\Domain\People\StudentSummary> $students
 * @var \DateTimeImmutable $today
 */
$isFiltered = $search !== '' || $groupId !== null;
?>
<header class="page-header">
    <div>
        <h1>Uczniowie</h1>
        <p class="page-header__subtitle">Zapisani słuchacze, ich grupy, opiekunowie i saldo płatności.</p>
    </div>
    <div class="page-header__actions">
        <a class="btn btn--primary" href="/students/new">
            <span class="icon" aria-hidden="true">person_add</span> Dodaj ucznia
        </a>
    </div>
</header>

<form class="search-bar" method="get" action="/students" role="search">
    <div class="field">
        <label class="field__label" for="search">Szukaj ucznia lub rodzica</label>
        <input class="input" type="search" id="search" name="search" value="<?= $this->e($search) ?>" maxlength="100">
    </div>
    <div class="field search-bar__filter">
        <label class="field__label" for="group">Grupa</label>
        <select class="select" id="group" name="group">
            <option value="">Wszystkie grupy</option>
            <?php foreach ($groups as $group): ?>
                <option value="<?= $this->e($group->id) ?>" <?= $group->id === $groupId ? 'selected' : '' ?>>
                    <?= $this->e($group->name) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <button class="btn btn--primary" type="submit">Szukaj</button>
    <?php if ($isFiltered): ?>
        <a class="btn btn--ghost" href="/students">Wyczyść filtry</a>
    <?php endif; ?>
</form>

<?php if ($students === []): ?>
    <p class="card empty-state">Brak uczniów pasujących do wyszukiwania.</p>
<?php else: ?>
    <div class="table-wrap">
        <table class="table table--stack">
            <caption>Liczba uczniów: <?= $this->e(count($students)) ?></caption>
            <thead>
                <tr>
                    <th scope="col">Uczeń</th>
                    <th scope="col">Wiek</th>
                    <th scope="col">Grupa</th>
                    <th scope="col">Opiekun / płatnik</th>
                    <th scope="col" class="table__num">Saldo</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($students as $student): ?>
                    <?php $age = $student->age($today); ?>
                    <tr>
                        <th scope="row">
                            <span class="person">
                                <span class="avatar" aria-hidden="true"><?= $this->e($student->initials()) ?></span>
                                <span>
                                    <span class="person__name"><?= $this->e($student->fullName()) ?></span>
                                    <span class="table__sub"><?= $this->e($student->email ?? 'brak e-maila (konto rodzica)') ?></span>
                                </span>
                            </span>
                        </th>
                        <td data-label="Wiek" class="table__nowrap"><?= $age === null ? '—' : $this->e($age) . ' lat' ?></td>
                        <td data-label="Grupa">
                            <?php foreach ($student->groups as $id => $groupName): ?>
                                <a class="badge badge--primary" href="/groups/<?= $this->e($id) ?>"><?= $this->e($groupName) ?></a>
                            <?php endforeach; ?>
                        </td>
                        <td data-label="Opiekun / płatnik">
                            <span>
                                <?php if ($student->guardians !== []): ?>
                                    <?= $this->e(implode(', ', $student->guardians)) ?>
                                <?php else: ?>
                                    Pełnoletni, bez opiekuna
                                <?php endif; ?>
                                <span class="table__sub">
                                    <?php if ($student->guardians === [] && $student->payer !== $student->fullName()): ?>
                                        Płatnik: <?= $this->e($student->payer) ?>
                                    <?php elseif ($student->contactPhone !== null): ?>
                                        tel. <?= $this->e($format->phone($student->contactPhone)) ?>
                                    <?php endif; ?>
                                </span>
                            </span>
                        </td>
                        <td data-label="Saldo" class="table__num">
                            <?php /* Colour is not the only signal (WCAG): a word says what the number means. */ ?>
                            <span>
                                <?php if ($student->balanceCents < 0): ?>
                                    <span class="badge badge--danger"><?= $this->e($format->money($student->balanceCents)) ?></span>
                                    <span class="table__sub">zaległość</span>
                                <?php elseif ($student->balanceCents > 0): ?>
                                    <span class="badge badge--success">+<?= $this->e($format->money($student->balanceCents)) ?></span>
                                    <span class="table__sub">nadpłata</span>
                                <?php else: ?>
                                    <span class="badge"><?= $this->e($format->money(0)) ?></span>
                                    <span class="table__sub">rozliczone</span>
                                <?php endif; ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
