<?php
/**
 * @var \App\Core\View $this
 * @var string $email value typed before a failed attempt (the password is never sent back)
 * @var bool $loggedOut shown once right after logout
 * @var string|null $error generic login error (wrong e-mail or password)
 * @var array<string, string> $errors per-field errors (empty field, not an e-mail)
 */
// Links a field to its own error, or to the generic alert, so screen readers read the reason.
$describedBy = static fn (string $field): ?string => isset($errors[$field])
    ? $field . '-error'
    : ($error !== null ? 'login-error' : null);
?>
<section class="auth-card" aria-labelledby="login-title">
    <div class="auth-card__brand">
        <span class="auth-card__logo" aria-hidden="true"><span class="icon">school</span></span>
        <p class="auth-card__name"><span>Lingua<span class="brand__accent">Desk</span></span> <span class="badge badge--primary">Portal</span></p>
        <p class="auth-card__tagline">Panel zarządzania szkołą językową</p>
    </div>

    <h1 id="login-title">Zaloguj się</h1>
    <p class="auth-card__intro">Wprowadź swoje dane, aby uzyskać dostęp do panelu sekretariatu, lektora lub rodzica.</p>

    <?php if ($loggedOut && $error === null): ?>
        <p class="alert alert--success" role="status">
            <span class="icon" aria-hidden="true">check_circle</span>
            <span>Wylogowano. Do zobaczenia!</span>
        </p>
    <?php endif; ?>

    <?php if ($error !== null): ?>
        <?php /* role="alert": screen readers read the message as soon as the page loads. */ ?>
        <div class="alert alert--error" role="alert" id="login-error">
            <span class="icon" aria-hidden="true">error</span>
            <div>
                <p class="alert__title">Błąd logowania</p>
                <p><?= $this->e($error) ?></p>
            </div>
            <?= $this->partial('alert-close') ?>
        </div>
    <?php endif; ?>

    <form class="form" method="post" action="/login" novalidate data-validate>
        <div class="field">
            <label class="field__label" for="email">Adres e-mail <span class="field__required" aria-hidden="true">*</span></label>
            <div class="input-group">
                <span class="icon" aria-hidden="true">mail</span>
                <input class="input" type="email" id="email" name="email" value="<?= $this->e($email) ?>"
                    autocomplete="username" required maxlength="254"
                    <?= $describedBy('email') !== null ? 'aria-invalid="true" aria-describedby="' . $describedBy('email') . '"' : '' ?>>
            </div>
            <?php if (isset($errors['email'])): ?>
                <p class="field__error" id="email-error"><?= $this->e($errors['email']) ?></p>
            <?php endif; ?>
        </div>

        <div class="field">
            <label class="field__label" for="password">Hasło <span class="field__required" aria-hidden="true">*</span></label>
            <div class="input-group input-group--action">
                <span class="icon" aria-hidden="true">lock</span>
                <input class="input" type="password" id="password" name="password"
                    autocomplete="current-password" required
                    <?= $describedBy('password') !== null ? 'aria-invalid="true" aria-describedby="' . $describedBy('password') . '"' : '' ?>>
                <?php /* Hidden until password-toggle.js starts. */ ?>
                <button class="input-group__action" type="button" data-password-toggle
                    aria-controls="password" aria-pressed="false" hidden>
                    <span class="icon" aria-hidden="true">visibility</span>
                    <span class="visually-hidden">Pokaż hasło</span>
                </button>
            </div>
            <?php if (isset($errors['password'])): ?>
                <p class="field__error" id="password-error"><?= $this->e($errors['password']) ?></p>
            <?php endif; ?>
        </div>

        <button class="btn btn--primary btn--block btn--lg" type="submit" data-busy-label="Logowanie…">
            Zaloguj
            <span class="icon" aria-hidden="true">arrow_forward</span>
        </button>
    </form>

    <div class="auth-card__footer">
        <ul class="tag-list" aria-label="Panel dla">
            <li class="badge">Sekretariat</li>
            <li class="badge">Lektorzy</li>
            <li class="badge">Słuchacze i rodzice</li>
        </ul>
        <p>Nie masz jeszcze konta? Skontaktuj się z sekretariatem szkoły:
            <a href="mailto:sekretariat@linguadesk.example">sekretariat@linguadesk.example</a></p>
    </div>
</section>
