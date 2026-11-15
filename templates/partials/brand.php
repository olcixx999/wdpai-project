<?php
/**
 * LinguaDesk logo + name, used in the app header and on the login page.
 *
 * @var \App\Core\View $this
 * @var string $href where the logo links to
 */
?>
<a class="brand" href="<?= $this->e($href) ?>">
    <span class="brand__logo" aria-hidden="true"><span class="icon">school</span></span>
    <span class="brand__name">Lingua<span class="brand__accent">Desk</span></span>
</a>
