<?php
/**
 * @var \App\Core\View $this
 * @var string $email value typed before a failed attempt (the password is never sent back)
 * @var string|null $error generic login error
 */
$hasError = $error !== null;
?>
<section class="auth-card" aria-labelledby="login-title">
    <div class="auth-card__brand">
        <span class="auth-card__logo" aria-hidden="true"><span class="icon">school</span></span>
        <p class="auth-card__name"><span>Lingua<span class="brand__accent">Desk</span></span> <span class="badge badge--primary">Portal</span></p>
        <p class="auth-card__tagline">Panel zarządzania szkołą językową</p>
    </div>

    <h1 id="login-title">Zaloguj się</h1>
    <p class="auth-card__intro">Wprowadź swoje dane, aby uzyskać dostęp do panelu sekretariatu, lektora lub rodzica.</p>

    <?php if ($hasError): ?>
        <?php /* role="alert": screen readers read the message as soon as the page loads. */ ?>
        <div class="alert alert--error" role="alert" id="login-error">
            <span class="icon" aria-hidden="true">error</span>
            <div>
                <p class="alert__title">Błąd logowania</p>
                <p><?= $this->e($error) ?></p>
            </div>
        </div>
    <?php endif; ?>

    <form class="form" method="post" action="/login" novalidate>
        <div class="field">
            <label class="field__label" for="email">Adres e-mail <span class="field__required" aria-hidden="true">*</span></label>
            <div class="input-group">
                <span class="icon" aria-hidden="true">mail</span>
                <input class="input" type="email" id="email" name="email" value="<?= $this->e($email) ?>"
                    autocomplete="username" required maxlength="254"
                    <?= $hasError ? 'aria-invalid="true" aria-describedby="login-error"' : '' ?>>
            </div>
        </div>

        <div class="field">
            <label class="field__label" for="password">Hasło <span class="field__required" aria-hidden="true">*</span></label>
            <div class="input-group">
                <span class="icon" aria-hidden="true">lock</span>
                <input class="input" type="password" id="password" name="password"
                    autocomplete="current-password" required
                    <?= $hasError ? 'aria-invalid="true" aria-describedby="login-error"' : '' ?>>
            </div>
        </div>

        <button class="btn btn--primary btn--block btn--lg" type="submit">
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
