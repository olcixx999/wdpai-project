/**
 * Entry point for the page's JavaScript. Each feature lives in its own module;
 * this file only starts them. Modules run after the HTML is parsed, so elements exist.
 */
import { initDismiss } from './dismiss.js';
import { initFormValidation } from './form-validation.js';
import { initGuardianSearch } from './guardian-search.js';
import { initPasswordToggle } from './password-toggle.js';
import { initStudentForm } from './student-form.js';
import { initSubmitLock } from './submit-lock.js';
import { initThemeToggle } from './theme.js';

initThemeToggle();
initFormValidation();
initStudentForm();
initGuardianSearch();
initPasswordToggle();
initDismiss();
initSubmitLock();
