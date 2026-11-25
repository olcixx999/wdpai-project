/**
 * "Show password" button next to a password field (the eye icon from the design).
 * The label stays "Pokaż hasło"; aria-pressed tells screen readers whether it is on.
 */
export function initPasswordToggle() {
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        const input = document.getElementById(button.getAttribute('aria-controls'));
        const icon = button.querySelector('.icon');
        button.hidden = false;

        button.addEventListener('click', () => {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(show));
            icon.textContent = show ? 'visibility_off' : 'visibility';
            input.focus(); // the user usually keeps typing
        });
    });

    // Never send or let the browser remember the password as plain text: switch back before submit.
    document.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', () => {
            form.querySelectorAll('[data-password-toggle]').forEach((button) => {
                const input = document.getElementById(button.getAttribute('aria-controls'));
                input.type = 'password';
            });
        });
    });
}
