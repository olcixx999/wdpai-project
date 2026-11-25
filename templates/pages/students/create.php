<?php
/**
 * @var \App\Core\View $this
 * @var array<int, string> $groupOptions group id => "name (free seats)"
 * @var array<string, string> $relations
 * @var array<string, string> $old values typed before a failed submit (lab 6)
 * @var array<string, string> $errors field name => message (lab 6)
 * @var string $today Y-m-d, the latest allowed date of birth
 */
$field = fn (string $name, string $label, array $options = []): string => $this->partial('field', [
    'name' => $name,
    'label' => $label,
    'value' => $old[$name] ?? '',
    'error' => $errors[$name] ?? null,
    ...$options,
]);
?>
<a class="back-link" href="/students">← Wróć do listy uczniów</a>

<header class="page-header">
    <div>
        <h1>Dodaj ucznia</h1>
        <p class="page-header__subtitle">Wpisz dane opiekuna i ucznia, a potem wybierz grupę.</p>
    </div>
</header>

<?php /* novalidate: the browser's own bubbles are off; form-validation.js shows our messages instead. */ ?>
<form class="card form" method="post" action="/students" novalidate data-validate
    data-adult-age="<?= $this->e(\App\Domain\People\Adulthood::AGE) ?>">
    <fieldset class="form-section">
        <legend class="form-section__title"><span class="step-badge" aria-hidden="true">1</span> Rodzic / opiekun</legend>
        <p class="form-section__intro">
            Jeśli rodzic ma już w szkole inne dziecko, użyj tego samego e-maila — nie powstanie drugi profil.
            Pomiń tę część dla ucznia pełnoletniego.
        </p>
        <?php /* Filled in by student-form.js when the date of birth shows a minor. */ ?>
        <p class="alert alert--warning" data-guardian-note hidden></p>

        <?php /* Live search (guardian-search.js, fetch GET /api/guardians). Hidden without JavaScript:
                 then the e-mail typed below still finds an existing parent on the server. */ ?>
        <div class="guardian-search" data-guardian-search data-endpoint="/api/guardians" hidden>
            <?= $field('guardian_search', 'Szukaj rodzica w systemie', [
                'type' => 'search',
                'hint' => 'E-mail, telefon lub nazwisko (co najmniej 3 znaki).',
                // guardian_id is a hidden field, so its error is shown here.
                'error' => $errors['guardian_search'] ?? $errors['guardian_id'] ?? null,
                'attrs' => ['autocomplete' => 'off', 'maxlength' => 100, 'aria-controls' => 'guardian-results'],
            ]) ?>
            <p class="guardian-search__status" data-status role="status"></p>
            <ul class="guardian-search__results" id="guardian-results" data-results></ul>
            <div class="guardian-search__selected" data-selected hidden>
                <span class="icon" aria-hidden="true">check_circle</span>
                <p>Wybrano z systemu: <strong data-selected-name></strong>. Dziecko zostanie dopisane do tej osoby.</p>
                <button class="btn btn--ghost" type="button" data-clear>Zmień</button>
            </div>
        </div>
        <input type="hidden" name="guardian_id" value="<?= $this->e($old['guardian_id'] ?? '') ?>" data-guardian-id>
        <div class="form-grid">
            <?= $field('guardian_first_name', 'Imię opiekuna', ['attrs' => ['autocomplete' => 'off', 'maxlength' => 100]]) ?>
            <?= $field('guardian_last_name', 'Nazwisko opiekuna', ['attrs' => ['autocomplete' => 'off', 'maxlength' => 100]]) ?>
            <?= $field('guardian_email', 'E-mail opiekuna', ['type' => 'email', 'attrs' => ['autocomplete' => 'off', 'maxlength' => 254]]) ?>
            <?= $field('guardian_phone', 'Telefon opiekuna', ['type' => 'tel', 'hint' => 'Np. 500 000 011', 'attrs' => ['autocomplete' => 'off', 'maxlength' => 20]]) ?>
            <?= $field('guardian_relation', 'Relacja z uczniem', ['type' => 'select', 'options' => $relations]) ?>
        </div>
    </fieldset>

    <fieldset class="form-section">
        <legend class="form-section__title"><span class="step-badge" aria-hidden="true">2</span> Dane ucznia</legend>
        <div class="form-grid">
            <?= $field('first_name', 'Imię', ['required' => true, 'attrs' => ['autocomplete' => 'off', 'maxlength' => 100]]) ?>
            <?= $field('last_name', 'Nazwisko', ['required' => true, 'attrs' => ['autocomplete' => 'off', 'maxlength' => 100]]) ?>
            <?= $field('date_of_birth', 'Data urodzenia', ['type' => 'date', 'required' => true, 'hint' => 'Na tej podstawie system liczy wiek i pełnoletność.', 'attrs' => ['max' => $today]]) ?>
            <?= $field('email', 'E-mail ucznia', ['type' => 'email', 'hint' => 'Tylko dla ucznia pełnoletniego.', 'attrs' => ['autocomplete' => 'off', 'maxlength' => 254]]) ?>
        </div>
    </fieldset>

    <fieldset class="form-section">
        <legend class="form-section__title"><span class="step-badge" aria-hidden="true">3</span> Grupa</legend>
        <div class="form-grid">
            <?= $field('group_id', 'Grupa', ['type' => 'select', 'required' => true, 'options' => $groupOptions, 'hint' => 'Pełne grupy nie są dostępne.']) ?>
        </div>

        <div class="checkbox">
            <input type="checkbox" id="consent" name="consent" value="1" required
                <?= ($old['consent'] ?? '') === '1' ? 'checked' : '' ?>
                <?= isset($errors['consent']) ? 'aria-invalid="true" aria-describedby="consent-error"' : '' ?>>
            <label for="consent">
                Zgoda na regulamin i przetwarzanie danych osobowych (RODO)
                <span class="field__required" aria-hidden="true">*</span>
            </label>
        </div>
        <?php if (isset($errors['consent'])): ?>
            <p class="field__error" id="consent-error"><?= $this->e($errors['consent']) ?></p>
        <?php endif; ?>
    </fieldset>

    <div class="form-actions">
        <p class="field__hint"><span class="field__required" aria-hidden="true">*</span> Pola wymagane.</p>
        <div class="form-actions__buttons">
            <a class="btn btn--outline" href="/students">Anuluj</a>
            <button class="btn btn--primary" type="submit" data-busy-label="Zapisywanie…">
                <span class="icon" aria-hidden="true">check</span> Zapisz ucznia
            </button>
        </div>
    </div>
</form>
