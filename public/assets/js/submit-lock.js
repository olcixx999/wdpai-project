/**
 * Stops a form from being sent twice (double click, impatient second click).
 *
 * After a submit that is really going ahead, the button is disabled and shows its
 * data-busy-label ("Zapisywanie…"). The listener sits on the document, so it runs after
 * the form's own listeners: a submit that form-validation.js blocked
 * (event.defaultPrevented) does not lock anything.
 */
export function initSubmitLock() {
    document.addEventListener('submit', (event) => {
        if (event.defaultPrevented) {
            return;
        }

        const form = event.target;

        if (form.dataset.submitting === 'true') {
            event.preventDefault(); // already on its way: ignore the second submit
            return;
        }

        form.dataset.submitting = 'true';
        form.setAttribute('aria-busy', 'true');

        const button = event.submitter ?? form.querySelector('[type="submit"]');
        if (button) {
            button.dataset.originalHtml = button.innerHTML;
            if (button.dataset.busyLabel) {
                button.textContent = button.dataset.busyLabel;
            }
            button.disabled = true;
        }
    });

    // "Back" can restore this page from the browser's memory (bfcache) exactly as it was
    // left: with a locked button. Unlock everything when the page is shown again.
    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) {
            return;
        }
        document.querySelectorAll('form[data-submitting]').forEach((form) => {
            delete form.dataset.submitting;
            form.removeAttribute('aria-busy');
            form.querySelectorAll('[data-original-html]').forEach((button) => {
                button.innerHTML = button.dataset.originalHtml;
                delete button.dataset.originalHtml;
                button.disabled = false;
            });
        });
    });
}
