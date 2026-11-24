/**
 * Entry point for the page's JavaScript. Each feature lives in its own module;
 * this file only starts them. Modules run after the HTML is parsed, so elements exist.
 */
import { initFormValidation } from './form-validation.js';
import { initStudentForm } from './student-form.js';
import { initThemeToggle } from './theme.js';

initThemeToggle();
initFormValidation();
initStudentForm();
