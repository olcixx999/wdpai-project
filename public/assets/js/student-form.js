/**
 * "Add student" form: shows the age as soon as the date of birth is entered, and for
 * a minor marks the guardian section as required — the same rule the server checks
 * (Adulthood.php, NewStudentForm). The adult age comes from the server through
 * data-adult-age, so the number 18 is written in one place only.
 */

const GUARDIAN_REQUIRED = ['guardian_first_name', 'guardian_last_name', 'guardian_relation'];

/** Full years between two 'YYYY-MM-DD' dates, like PHP's $birth->diff($today)->y. */
export function ageOn(birthIso, todayIso) {
    const [by, bm, bd] = birthIso.split('-').map(Number);
    const [ty, tm, td] = todayIso.split('-').map(Number);
    const hadBirthdayThisYear = tm > bm || (tm === bm && td >= bd);

    return ty - by - (hadBirthdayThisYear ? 0 : 1);
}

/** Polish plural: 1 rok, 2–4 lata (but 12–14 lat), 5+ lat. */
export function yearsLabel(years) {
    if (years === 1) {
        return '1 rok';
    }
    const lastDigit = years % 10;
    const lastTwo = years % 100;
    const isFew = lastDigit >= 2 && lastDigit <= 4 && (lastTwo < 12 || lastTwo > 14);

    return `${years} ${isFew ? 'lata' : 'lat'}`;
}

/** Turns "required" on or off for a guardian field, with the visual asterisk in its label. */
function setRequired(field, required) {
    field.required = required;
    const label = document.querySelector(`label[for="${field.id}"]`);
    let star = label.querySelector('[data-required-star]');

    if (required && !star) {
        star = document.createElement('span');
        star.className = 'field__required';
        star.setAttribute('aria-hidden', 'true'); // "required" itself is announced by the input
        star.dataset.requiredStar = '';
        star.textContent = '*';
        label.append(' ', star);
    } else if (!required && star) {
        star.remove();
    }
}

export function initStudentForm() {
    const form = document.querySelector('form[data-adult-age]');
    if (!form) {
        return;
    }

    const adultAge = Number(form.dataset.adultAge);
    const birth = form.querySelector('#date_of_birth');
    const note = form.querySelector('[data-guardian-note]');
    const guardianFields = GUARDIAN_REQUIRED.map((id) => form.querySelector(`#${id}`));

    // Created once, empty, before anything changes: screen readers only announce
    // updates of a live region that already exists.
    const age = document.createElement('p');
    age.className = 'age-status';
    age.setAttribute('aria-live', 'polite');
    birth.closest('.field').append(age);

    const update = () => {
        const valid = birth.value !== '' && birth.validity.valid;
        const years = valid ? ageOn(birth.value, birth.max) : null;
        const isMinor = years !== null && years < adultAge;

        age.textContent = years === null ? '' : `Wiek: ${yearsLabel(years)} (${isMinor ? 'niepełnoletni' : 'pełnoletni'})`;
        note.textContent = isMinor
            ? `Uczeń ma ${yearsLabel(years)}, więc dane opiekuna są wymagane (imię, nazwisko, relacja oraz e-mail lub telefon).`
            : '';
        note.hidden = !isMinor;
        guardianFields.forEach((field) => setRequired(field, isMinor));
    };

    birth.addEventListener('change', update);
    birth.addEventListener('input', update);
    update(); // after a failed submit the date is already filled in
}
