import './scss/style.scss';
import { AVAILABILITY_ERROR_MESSAGE, initAvailabilityList, isSubmitBlockedByAvailability } from './availability';
import { parseBookingNow } from './booking';
import { initCustomSelects } from './custom-select';
import { initDatepickers } from './datepicker';
import { initPhoneInputs } from './phone-mask';
import { initPlacesAutocomplete } from './places';
import { submitForm } from './submission';
import { clearValidationState, setupValidationClearing, validateForm } from './validation';

document.addEventListener('DOMContentLoaded', function () {
  const config = window.zippio;
  if (!config) {
    console.warn('Zippio: configuration missing; public form scripts disabled.');
    return;
  }

  document.querySelectorAll('.zippio-container').forEach(container => {
    const form = container.querySelector('.zippio-form');
    if (!form) return;

    const htmlForm = form as HTMLFormElement;
    const bookingNow = parseBookingNow(htmlForm.dataset.bookingNow);

    void (async () => {
      let blockingIntervals: Awaited<ReturnType<typeof initAvailabilityList>> = [];
      if (htmlForm.dataset.diaryList === '1' && bookingNow) {
        try {
          blockingIntervals = await initAvailabilityList(htmlForm, config, bookingNow);
        } catch {
          const messageEl = document.createElement('div');
          messageEl.className = 'zippio-message zippio-message--error';
          messageEl.textContent = AVAILABILITY_ERROR_MESSAGE;
          htmlForm.appendChild(messageEl);
        }
      }

      if (isSubmitBlockedByAvailability(htmlForm)) {
        (container as HTMLElement).style.display = '';
        return;
      }

      initCustomSelects(container);
      initDatepickers(container, blockingIntervals);
      initPhoneInputs(container);
      setupValidationClearing(form);

      (container as HTMLElement).style.display = '';
    })();

    form.addEventListener('submit', async function (e) {
      e.preventDefault();

      if (isSubmitBlockedByAvailability(htmlForm)) {
        return false;
      }

      clearValidationState(form);

      if (!validateForm(form)) {
        const fieldEl = form.querySelector('.zippio-field--error');
        if (fieldEl) {
          fieldEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        return false;
      }

      const btn = form.querySelector<HTMLButtonElement>('.zippio-submit');
      if (!btn) return false;

      await submitForm(form, btn, config);

      return false;
    });
  });

  if (config.places?.enabled) {
    initPlacesAutocomplete(config);
  }
});
