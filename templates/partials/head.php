<?php
/**
 * Shared <head> content for every layout (main app and login page).
 *
 * @var \App\Core\View $this
 * @var string $pageTitle
 */
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<script>
    // Picks the colour theme BEFORE the page is drawn, so a dark page never flashes white first.
    // It must stay inline and above the stylesheets: an external file would load too late.
    // A saved choice (localStorage) wins; without one the system setting decides.
    (() => {
        let saved = null;
        try {
            saved = localStorage.getItem('theme');
        } catch (error) {
            // Storage can be blocked (e.g. strict privacy mode): then just follow the system.
        }
        const systemPrefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        const theme = saved === 'dark' || saved === 'light' ? saved : (systemPrefersDark ? 'dark' : 'light');
        document.documentElement.dataset.theme = theme;
    })();
</script>
<title><?= $this->e($pageTitle) ?> · LinguaDesk</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<?php /* Only the icons we use (names must be in alphabetical order). */ ?>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&icon_names=account_balance,add,arrow_forward,auto_awesome,calendar_today,check,check_circle,close,dark_mode,dashboard,error,fact_check,group,how_to_reg,light_mode,lock,logout,mail,meeting_room,menu_book,payments,person,person_add,receipt_long,schedule,school,visibility,visibility_off,warning&display=block">
<link rel="stylesheet" href="/assets/css/tokens.css">
<link rel="stylesheet" href="/assets/css/base.css">
<link rel="stylesheet" href="/assets/css/layout.css">
<link rel="stylesheet" href="/assets/css/components.css">
<script type="module" src="/assets/js/main.js"></script>
