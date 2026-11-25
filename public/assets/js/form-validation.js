/**
 * Client-side form validation for every <form data-validate>.
 *
 * The rules are the ones already written in the HTML (required, type="email", maxlength,
 * max for dates), read through the browser's Constraint Validation API (input.validity).
 * Messages appear in the same place and style as the server's, so the user sees one
 * consistent form. This is only a convenience: the server checks everything again.
 */

const MESSAGES = {
    required: 'To pole jest wymagane.',
    checkbox: 'Zaznacz to pole, aby kontynuować.',
    email: 'Podaj poprawny adres e-mail.',
    date: 'Podaj poprawną datę.',
    future: 'Data nie może być z przyszłości.',
    phone: 'Podaj poprawny numer telefonu.',
    tooLong: (max) => `Maksymalnie ${max} znaków.`,
};

/** Same rule as the server's Phone rule: 9–15 digits, optional +, spaces and dashes allowed. */
function isPhone(value) {
    return /^\+?[0-9]{9,15}$/.test(value.replace(/[\s-]/g, ''));
}

/** @returns {string|null} the error message for one field, or null when it is fine */
function errorFor(field) {
    const { validity } = field;
    const value = field.value.trim();

    if (validity.valueMissing || (field.required && field.type !== 'checkbox' && value === '')) {
        return field.type === 'checkbox' ? MESSAGES.checkbox : MESSAGES.required;
    }
    if (value === '') {
        return null; // optional and empty: nothing else to check
    }
    if (validity.typeMismatch && field.type === 'email') {
        return MESSAGES.email;
    }
    if (validity.badInput) {
        return MESSAGES.date;
    }
    if (validity.rangeOverflow && field.type === 'date') {
        return MESSAGES.future;
    }
    if (validity.tooLong || (field.maxLength > 0 && value.length > field.maxLength)) {
        return MESSAGES.tooLong(field.maxLength);
    }
    if (field.type === 'tel' && !isPhone(value)) {
        return MESSAGES.phone;
    }

    return null;
}

/** Finds the message element under a field, creating it the first time. */
function errorElement(field) {
    const id = `${field.id}-error`;
    let element = document.getElementById(id);

    if (!element) {
        element = document.createElement('p');
        element.className = 'field__error';
        element.id = id;
        const checkbox = field.closest('.checkbox');
        if (checkbox) {
            checkbox.after(element);
        } else {
            field.closest('.field').append(element);
        }
    }

    return element;
}

/** Links (or unlinks) the error to the field, keeping any hint that is already linked. */
function setDescribedBy(field, errorId, linked) {
    const ids = new Set((field.getAttribute('aria-describedby') ?? '').split(' ').filter(Boolean));
    if (linked) {
        ids.add(errorId);
    } else {
        ids.delete(errorId);
    }
    if (ids.size > 0) {
        field.setAttribute('aria-describedby', [...ids].join(' '));
    } else {
        field.removeAttribute('aria-describedby');
    }
}

/** Shows or clears the message of one field. @returns {boolean} true when the field is valid */
function validateField(field) {
    const message = errorFor(field);
    const errorId = `${field.id}-error`;

    if (message === null) {
        document.getElementById(errorId)?.remove();
        field.removeAttribute('aria-invalid');
        setDescribedBy(field, errorId, false);
        return true;
    }

    errorElement(field).textContent = message;
    field.setAttribute('aria-invalid', 'true');
    setDescribedBy(field, errorId, true);
    return false;
}

function initForm(form) {
    const fields = [...form.querySelectorAll('input:not([type=hidden]), select, textarea')].filter((field) => field.id);

    form.addEventListener('submit', (event) => {
        const invalid = fields.filter((field) => !validateField(field));

        if (invalid.length > 0) {
            event.preventDefault(); // nothing is sent; the user fixes the fields first
            invalid[0].focus(); // a screen reader now reads the label and its error
        }
    });

    for (const field of fields) {
        // Check when the user leaves a field they changed, not while they are still typing.
        field.addEventListener('change', () => validateField(field));
        // A field already marked wrong is re-checked on every keystroke, so the error
        // disappears as soon as it is fixed.
        field.addEventListener('input', () => {
            if (field.getAttribute('aria-invalid') === 'true') {
                validateField(field);
            }
        });
    }
}

export function initFormValidation() {
    document.querySelectorAll('form[data-validate]').forEach(initForm);
}
