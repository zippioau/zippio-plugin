import { getAjaxErrorMessage, getAjaxFieldErrors, parseAjaxResponse } from './ajax';
import { isSubmitBlockedByAvailability } from './availability';
import type { FormControl } from './dom';
import { getAddressAutocompleteDisplayValue } from './validation';

const SUBMIT_LABEL_DATA_KEY = 'zippioSubmitLabel';
const SUBMIT_SPINNER_HTML =
  '<svg class="zippio-spinner" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle style="opacity:.25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path style="opacity:.75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>';

export function setSubmitButtonLoading(btn: HTMLButtonElement, loading: boolean): void {
  if (loading) {
    if (!btn.dataset[SUBMIT_LABEL_DATA_KEY]) {
      btn.dataset[SUBMIT_LABEL_DATA_KEY] = btn.innerHTML.trim();
    }

    btn.classList.add('zippio-submit--loading');
    btn.disabled = true;
    btn.setAttribute('aria-busy', 'true');
    btn.innerHTML = SUBMIT_SPINNER_HTML;
    return;
  }

  btn.classList.remove('zippio-submit--loading');
  btn.removeAttribute('aria-busy');
  btn.innerHTML = btn.dataset[SUBMIT_LABEL_DATA_KEY] ?? 'Send';
  btn.disabled = false;
}

function showFormMessage(form: Element, message: string, type: 'success' | 'error'): void {
  form.querySelectorAll('.zippio-message').forEach(el => el.remove());
  const messageEl = document.createElement('div');
  messageEl.className = `zippio-message zippio-message--${type}`;
  messageEl.textContent = message;
  form.appendChild(messageEl);
}

function applyFieldErrors(form: Element, fieldErrors: Record<string, string>): void {
  Object.entries(fieldErrors).forEach(([name, message]) => {
    const input = form.querySelector<HTMLElement>(`[name="${CSS.escape(name)}"]`);
    const field = input?.closest('.zippio-field');
    if (!field) {
      return;
    }

    field.classList.add('zippio-field--error');
    field.querySelectorAll('.zippio-field__error').forEach(el => el.remove());

    const errorEl = document.createElement('div');
    errorEl.className = 'zippio-field__error';
    errorEl.textContent = message;
    field.appendChild(errorEl);
  });
}

export async function submitForm(
  form: Element,
  btn: HTMLButtonElement,
  config: ZippioSettings,
): Promise<void> {
  setSubmitButtonLoading(btn, true);

  const payload = new FormData();
  payload.append('nonce', config.ajax.nonce);
  payload.append('action', 'zippio_submit');

  const formIdInput = form.querySelector<HTMLInputElement>('input[name="form_id"]');
  if (formIdInput) {
    payload.append('form_id', formIdInput.value);
  }

  const data: Record<string, unknown> = {};
  form.querySelectorAll('input, textarea, select, .js-zippio-address-autocomplete').forEach(el => {
    const input = el as FormControl & HTMLElement;
    if (input instanceof HTMLInputElement && input.type === 'file') return;
    if (input.name === 'form_id') return;
    if (input instanceof HTMLInputElement && input.type === 'checkbox') {
      data[input.name] = input.checked;
    } else if (input instanceof HTMLInputElement && input.type === 'radio') {
      if (input.checked) data[input.name] = input.value;
    } else if (input.classList.contains('js-zippio-address-parts')) {
      const raw = input.value.trim();
      let value: Record<string, unknown> = {};
      if (raw !== '') {
        try {
          const parsed = JSON.parse(raw);
          value = parsed && typeof parsed === 'object' && !Array.isArray(parsed) ? parsed : {};
        } catch (err) {
          console.error('Failed to parse address field value', err);
        }
      }
      data[input.name] = value;
    } else if (input.classList.contains('js-zippio-address-autocomplete')) {
      data[input.name] = getAddressAutocompleteDisplayValue(input);
    } else {
      data[input.name] = input.value;
    }
  });
  payload.append('data', JSON.stringify(data));

  form.querySelectorAll<HTMLInputElement>('input[type="file"]').forEach(input => {
    if (!input.files) return;
    Array.from(input.files).forEach((file, idx) => {
      payload.append(`${input.name}[${idx}]`, file);
    });
  });

  if (config.google_recaptcha.enabled == 1) {
    const publicKey = config.google_recaptcha.public_key;
    if (publicKey) {
      const token = await grecaptcha.execute(publicKey, { action: 'zippio_submit' });
      payload.append('recaptcha_token', token);
    }
  }

  try {
    const res = await fetch(config.ajax.url, {
      method: 'POST',
      body: payload,
    });

    const result = parseAjaxResponse<{ message?: string }>(await res.text());

    if (result.success) {
      const submitSuccessEvent = new CustomEvent('submitSuccess', { detail: result });
      form.dispatchEvent(submitSuccessEvent);

      const successMessage = typeof result.data === 'object' && result.data !== null && 'message' in result.data
        ? String(result.data.message ?? 'Form submitted successfully!')
        : 'Form submitted successfully!';
      showFormMessage(form, successMessage, 'success');
    } else {
      const errorMessage = getAjaxErrorMessage(result.data);
      showFormMessage(form, errorMessage, 'error');

      const fieldErrors = getAjaxFieldErrors(result.data);
      if (Object.keys(fieldErrors).length > 0) {
        applyFieldErrors(form, fieldErrors);
      }
    }
  } catch (err) {
    console.error('Form submission failed', err);
    showFormMessage(form, 'Something went wrong. Try again later.', 'error');
  }

  const messageEl = form.querySelector('.zippio-message');
  if (messageEl && typeof messageEl.scrollIntoView === 'function') {
    messageEl.scrollIntoView({ behavior: 'auto', block: 'nearest' });
  }

  setSubmitButtonLoading(btn, false);
  const formEl = form as HTMLFormElement;
  if (isSubmitBlockedByAvailability(formEl)) {
    btn.disabled = true;
  }
}
