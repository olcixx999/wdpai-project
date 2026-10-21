<?php
/**
 * @var \App\Core\View $this
 * @var \App\Domain\Academics\Group $group
 */
?>
<article>
    <h1><?= $this->e($group->name) ?></h1>

    <dl>
        <dt>Język</dt>
        <dd><?= $this->e($group->language) ?></dd>

        <dt>Poziom</dt>
        <dd><?= $this->e($group->level) ?></dd>

        <dt>Lektor</dt>
        <dd><?= $this->e($group->teacherName) ?></dd>

        <dt>Termin</dt>
        <dd><?= $this->e($group->schedule) ?></dd>

        <dt>Zapisani uczniowie</dt>
        <dd><?= $this->e($group->studentCount) ?> / <?= $this->e($group->capacity) ?></dd>
    </dl>

    <p><a href="/groups">Wróć do listy grup</a></p>
</article>
