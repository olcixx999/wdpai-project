<?php
/**
 * One labelled form control with an optional hint and error message.
 * Every form uses this partial, so labels, ids and error handling are written once.
 *
 * @var \App\Core\View $this
 * @var string $name field name; also used as the id
 * @var string $label
 * @var string $type text | email | tel | date | select (default: text)
 * @var string $value current value (after a failed submit: what the user typed)
 * @var bool $required
 * @var string|null $hint help text under the field
 * @var string|null $error validation message (lab 6)
 * @var array<string, string> $options for type=select: value => label
 * @var array<string, string|int> $attrs extra attributes, e.g. ['autocomplete' => 'given-name']
 */
$type ??= 'text';
$value ??= '';
$required ??= false;
$hint ??= null;
$error ??= null;
$options ??= [];
$attrs ??= [];

// aria-describedby links the hint and the error to the field, so screen readers read them.
$describedBy = array_filter([$hint !== null ? $name . '-hint' : null, $error !== null ? $name . '-error' : null]);

$attributes = ['id' => $name, 'name' => $name, ...$attrs];
if ($required) {
    $attributes['required'] = 'required';
}
if ($describedBy !== []) {
    $attributes['aria-describedby'] = implode(' ', $describedBy);
}
if ($error !== null) {
    $attributes['aria-invalid'] = 'true';
}

$renderAttributes = fn (array $list): string => implode(' ', array_map(
    fn (string $key, string|int $val): string => $key . '="' . $this->e($val) . '"',
    array_keys($list),
    $list,
));
?>
<div class="field">
    <label class="field__label" for="<?= $this->e($name) ?>">
        <?= $this->e($label) ?>
        <?php if ($required): ?><span class="field__required" aria-hidden="true">*</span><?php endif; ?>
    </label>

    <?php if ($type === 'select'): ?>
        <select class="select" <?= $renderAttributes($attributes) ?>>
            <option value="">— wybierz —</option>
            <?php foreach ($options as $optionValue => $optionLabel): ?>
                <option value="<?= $this->e($optionValue) ?>" <?= (string) $optionValue === $value ? 'selected' : '' ?>>
                    <?= $this->e($optionLabel) ?>
                </option>
            <?php endforeach; ?>
        </select>
    <?php else: ?>
        <input class="input" type="<?= $this->e($type) ?>" value="<?= $this->e($value) ?>" <?= $renderAttributes($attributes) ?>>
    <?php endif; ?>

    <?php if ($hint !== null): ?>
        <p class="field__hint" id="<?= $this->e($name) ?>-hint"><?= $this->e($hint) ?></p>
    <?php endif; ?>
    <?php if ($error !== null): ?>
        <p class="field__error" id="<?= $this->e($name) ?>-error"><?= $this->e($error) ?></p>
    <?php endif; ?>
</div>
