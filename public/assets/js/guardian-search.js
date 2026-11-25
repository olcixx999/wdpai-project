/**
 * Live parent search in the "add student" form (Fetch API, GET).
 *
 * While the secretary types, the page asks GET /api/guardians?q=... for matching parents
 * and shows them without reloading. Choosing one fills in the guardian fields and puts the
 * parent's id into the hidden guardian_id, so the server links the child to that exact
 * person instead of creating a second copy of the parent.
 */

const DEBOUNCE_MS = 300;
const MIN_LENGTH = 3;
const GUARDIAN_FIELDS = {
    first_name: 'guardian_first_name',
    last_name: 'guardian_last_name',
    email: 'guardian_email',
    phone: 'guardian_phone',
};

/** Builds one result row with createElement/textContent: names from the database are never parsed as HTML. */
function resultItem(guardian, onChoose) {
    const item = document.createElement('li');
    item.className = 'guardian-search__item';

    const text = document.createElement('div');
    const name = document.createElement('p');
    name.className = 'item-list__title';
    name.textContent = guardian.name;
    const meta = document.createElement('p');
    meta.className = 'item-list__meta';
    const contact = [guardian.email, guardian.phone].filter(Boolean).join(' · ');
    meta.textContent = `${contact} — dzieci: ${guardian.children.join(', ')}`;
    text.append(name, meta);

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'btn btn--secondary';
    button.textContent = 'Wybierz';
    // The visible text is the same in every row, so the accessible name says whom it selects.
    button.setAttribute('aria-label', `Wybierz: ${guardian.name}`);
    button.addEventListener('click', () => onChoose(guardian));

    item.append(text, button);
    return item;
}

/** Turns a failed response into a message for the user. */
async function errorMessage(response) {
    if (response.status === 401) {
        return 'Sesja wygasła. Zaloguj się ponownie.';
    }
    if (response.status === 422) {
        const body = await response.json();
        return body.errors?.q ?? body.error;
    }
    return 'Nie udało się wyszukać. Spróbuj ponownie.';
}

export function initGuardianSearch() {
    const box = document.querySelector('[data-guardian-search]');
    if (!box) {
        return;
    }

    const form = box.closest('form');
    const input = box.querySelector('#guardian_search');
    const status = box.querySelector('[data-status]');
    const list = box.querySelector('[data-results]');
    const selected = box.querySelector('[data-selected]');
    const hiddenId = form.querySelector('[data-guardian-id]');
    const field = (name) => form.querySelector(`#${GUARDIAN_FIELDS[name]}`);
    let timer = null;
    let controller = null;

    box.hidden = false; // rendered hidden: without JavaScript there is no live search

    const showSelected = (name, { announce }) => {
        selected.querySelector('[data-selected-name]').textContent = name;
        selected.hidden = false;
        list.replaceChildren();
        Object.keys(GUARDIAN_FIELDS).forEach((key) => { field(key).readOnly = true; });
        if (announce) {
            status.textContent = `Wybrano: ${name}.`;
        }
    };

    const choose = (guardian) => {
        const [firstName, ...rest] = guardian.name.split(' ');
        field('first_name').value = firstName;
        field('last_name').value = rest.join(' ');
        field('email').value = guardian.email ?? '';
        field('phone').value = guardian.phone ?? '';
        hiddenId.value = String(guardian.id);
        input.value = '';
        showSelected(guardian.name, { announce: true });
        form.querySelector('#guardian_relation').focus(); // the only thing left to fill in
    };

    const clearChoice = () => {
        hiddenId.value = '';
        selected.hidden = true;
        Object.keys(GUARDIAN_FIELDS).forEach((key) => {
            field(key).readOnly = false;
            field(key).value = '';
        });
        status.textContent = '';
        input.focus();
    };

    const search = async (query) => {
        controller?.abort(); // an older, slower answer must not overwrite a newer one
        controller = new AbortController();
        box.setAttribute('aria-busy', 'true');
        status.textContent = 'Szukam…';

        try {
            const response = await fetch(`${box.dataset.endpoint}?q=${encodeURIComponent(query)}`, {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            });

            if (!response.ok) {
                list.replaceChildren();
                status.textContent = await errorMessage(response);
                return;
            }

            const { results } = await response.json();
            list.replaceChildren(...results.map((guardian) => resultItem(guardian, choose)));
            status.textContent = results.length === 0
                ? 'Nie znaleziono. Wpisz dane nowego opiekuna poniżej.'
                : `Znaleziono: ${results.length}. Wybierz osobę z listy.`;
        } catch (error) {
            if (error.name !== 'AbortError') { // aborting an old request is not an error
                list.replaceChildren();
                status.textContent = 'Brak połączenia z serwerem. Spróbuj ponownie.';
            }
        } finally {
            box.removeAttribute('aria-busy');
        }
    };

    input.addEventListener('input', () => {
        clearTimeout(timer);
        const query = input.value.trim();

        if (query.length < MIN_LENGTH) {
            controller?.abort();
            list.replaceChildren();
            status.textContent = '';
            return;
        }
        // Wait until the user stops typing: one request instead of one per keystroke.
        timer = setTimeout(() => search(query), DEBOUNCE_MS);
    });

    // Enter in the search box must not send the whole form.
    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
        }
    });

    selected.querySelector('[data-clear]').addEventListener('click', clearChoice);

    // After a failed submit the chosen guardian comes back from the server.
    if (hiddenId.value !== '') {
        showSelected(`${field('first_name').value} ${field('last_name').value}`.trim(), { announce: false });
    }
}
