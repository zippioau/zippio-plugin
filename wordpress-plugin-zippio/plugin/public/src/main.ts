import './scss/style.scss';
import { initCustomSelects } from './custom-select';
import { initDatepickers } from './datepicker';
import { initPlacesAutocomplete } from './places';
import { submitForm } from './submission';
import { clearValidationState, setupValidationClearing, validateForm } from './validation';

document.addEventListener('DOMContentLoaded', function () {
  const config = window.zippio;
  if (!config) {
    console.warn('Zippio: configuration missing; public form scripts disabled.');
    return;
  }

  document.querySelectorAll('.cc-container').forEach(container => {
    const form = container.querySelector('.cc-form');
    if (!form) return;

    initCustomSelects(container);
    initDatepickers(container);
    setupValidationClearing(form);

    form.addEventListener('submit', async function (e) {
      e.preventDefault();

      clearValidationState(form);

      if (!validateForm(form)) {
        const fieldEl = form.querySelector('.cc-field--error');
        if (fieldEl) {
          fieldEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        return false;
      }

      const btn = form.querySelector<HTMLButtonElement>('.cc-submit');
      if (!btn) return false;

      await submitForm(form, btn, config);

      return false;
    });

    (container as HTMLElement).style.display = '';
  });

  if (config.places?.enabled) {
    initPlacesAutocomplete(config);
  }
});
