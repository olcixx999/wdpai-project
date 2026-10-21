<?php
/**
 * @var \App\Core\View $this
 * @var string $search
 * @var list<\App\Domain\Academics\Group> $groups
 */
?>
<h1>Grupy</h1>

<form method="get" action="/groups" role="search">
    <label for="search">Szukaj grupy, języka lub lektora</label>
    <input type="search" id="search" name="search" value="<?= $this->e($search) ?>">
    <button type="submit">Szukaj</button>
</form>

<?php if ($groups === []): ?>
    <p>Brak grup pasujących do wyszukiwania.</p>
<?php else: ?>
    <table>
        <caption>Liczba grup: <?= $this->e(count($groups)) ?></caption>
        <thead>
            <tr>
                <th scope="col">Nazwa</th>
                <th scope="col">Poziom</th>
                <th scope="col">Lektor</th>
                <th scope="col">Termin</th>
                <th scope="col">Wolne miejsca</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($groups as $group): ?>
                <tr>
                    <th scope="row">
                        <a href="/groups/<?= $this->e($group->id) ?>"><?= $this->e($group->name) ?></a>
                    </th>
                    <td><?= $this->e($group->level) ?></td>
                    <td><?= $this->e($group->teacherName) ?></td>
                    <td><?= $this->e($group->schedule) ?></td>
                    <td><?= $this->e($group->freeSeats()) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
