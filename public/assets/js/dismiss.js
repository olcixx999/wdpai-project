/**
 * Close buttons on messages (flash messages, the login error).
 *
 * One click listener on the whole document handles every [data-dismiss] button, even
 * ones added later (event delegation), instead of one listener per button.
 */
/** Fields that pointed to the closed message (aria-describedby) must not point to nothing. */
function forgetReferences(id) {
    if (!id) {
        return;
    }
    document.querySelectorAll('[aria-describedby]').forEach((element) => {
        const ids = element.getAttribute('aria-describedby').split(' ').filter((ref) => ref !== id);
        if (ids.length > 0) {
            element.setAttribute('aria-describedby', ids.join(' '));
        } else {
            element.removeAttribute('aria-describedby');
        }
    });
}

export function initDismiss() {
    document.querySelectorAll('[data-dismiss]').forEach((button) => {
        button.hidden = false; // rendered hidden: without JavaScript it could do nothing
    });

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-dismiss]');
        if (!button) {
            return;
        }

        const alert = button.closest('.alert');
        const container = alert.parentElement;
        forgetReferences(alert.id);
        alert.remove();

        // The focused button no longer exists; move focus to the page content
        // so keyboard users do not lose their place.
        document.getElementById('main')?.focus();

        // An empty flash box would still take up space.
        if (container.matches('.flash') && container.children.length === 0) {
            container.remove();
        }
    });
}
