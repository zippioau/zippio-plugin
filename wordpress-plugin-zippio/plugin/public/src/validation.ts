import type { FormControl } from './dom';
import { isPhoneInputComplete } from './phone-complete';

export const EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

interface FieldConstraints {
  maxLength?: number;
  pattern?: RegExp;
  validationType?: string;
}

export const ADDRESS_SELECTION_ERROR = 'Please select an address from the suggestions.';

/** Visible text from Google PlaceAutocompleteElement (host value or shadow input). */
export function getAddressAutocompleteDisplayValue(autocomplete: Element): string {
  const host = autocomplete as HTMLElement & { value?: string };
  if (typeof host.value === 'string' && host.value.trim() !== '') {
    return host.value.trim();
  }

  const shadowInput = autocomplete.shadowRoot?.querySelector<HTMLInputElement>('input');
  if (shadowInput?.value.trim()) {
    return shadowInput.value.trim();
  }

  return typeof host.value === 'string' ? host.value.trim() : '';
}

/** Primary editable control for a field (never the hidden address-parts input). */
export function getFieldControl(field: Element): (FormControl & HTMLElement) | null {
  const autocomplete = field.querySelector('.js-zippio-address-autocomplete');
  if (autocomplete) {
    return autocomplete as FormControl & HTMLElement;
  }

  const addressInput = field.querySelector<HTMLInputElement>('.js-zippio-address');
  if (addressInput) {
    return addressInput;
  }

  const control = field.querySelector('textarea, select, input:not(.js-zippio-address-parts)');
  if (
    control instanceof HTMLInputElement ||
    control instanceof HTMLTextAreaElement ||
    control instanceof HTMLSelectElement
  ) {
    return control;
  }

  return null;
}

function getControlTrimmedValue(control: FormControl & HTMLElement): string {
  if (control.classList.contains('js-zippio-address-autocomplete')) {
    return getAddressAutocompleteDisplayValue(control);
  }

  return control.value.trim();
}

export function isValidEmail(email: string): boolean {
  return EMAIL_REGEX.test(email.trim());
}

function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null && !Array.isArray(value);
}

/** True when hidden address parts JSON includes a non-empty Google place id. */
export function hasValidAddressPlaceSelection(partsJson: string): boolean {
  const raw = partsJson.trim();
  if (raw === '' || raw === '{}') {
    return false;
  }

  try {
    const parsed: unknown = JSON.parse(raw);
    if (!isRecord(parsed)) {
      return false;
    }
    const placeId = parsed.place_id;
    return placeId != null && String(placeId).trim() !== '';
  } catch {
    return false;
  }
}

function showFieldError(field: Element, message: string): void {
  field.classList.add('zippio-field--error');
  field.querySelectorAll('.zippio-field__error').forEach(el => el.remove());
  const errorEl = document.createElement('div');
  errorEl.className = 'zippio-field__error';
  errorEl.textContent = message;
  field.appendChild(errorEl);
}

/** Validates that a filled address came from Google Places, not free typing only. */
export function validateAddressFieldSelection(field: Element): boolean {
  const autocomplete = field.querySelector('.js-zippio-address-autocomplete');
  if (!autocomplete) {
    return true;
  }

  const value = getAddressAutocompleteDisplayValue(autocomplete);
  if (value === '') {
    return true;
  }

  const hidden = field.querySelector<HTMLInputElement>('.js-zippio-address-parts');
  if (!hasValidAddressPlaceSelection(hidden?.value ?? '')) {
    showFieldError(field, ADDRESS_SELECTION_ERROR);
    return false;
  }

  field.classList.remove('zippio-field--error');
  field.querySelectorAll('.zippio-field__error').forEach(el => el.remove());
  return true;
}

function validatePhoneFields(form: Element): boolean {
  let valid = true;

  form.querySelectorAll<HTMLInputElement>('.js-zippio-phone').forEach((input) => {
    const field = input.closest('.zippio-field');
    if (!field || !field.classList.contains('zippio-field--required')) {
      return;
    }

    const value = input.value.trim();
    if (value === '' || !isPhoneInputComplete(input)) {
      valid = false;
      field.classList.add('zippio-field--error');
      field.querySelectorAll('.zippio-field__error').forEach((el) => el.remove());
      field.insertAdjacentHTML(
        'beforeend',
        '<div class="zippio-field__error">Please enter a valid phone number.</div>',
      );
    }
  });

  return valid;
}

function validateAddressFields(form: Element): boolean {
  if (!window.zippio?.places?.enabled) {
    return true;
  }

  let valid = true;
  form.querySelectorAll('.zippio-field').forEach(field => {
    if (!field.querySelector('.js-zippio-address-autocomplete')) {
      return;
    }
    if (!validateAddressFieldSelection(field)) {
      valid = false;
    }
  });
  return valid;
}

export function readFieldConstraints(element: Element): FieldConstraints {
  const constraints: FieldConstraints = {};
  const maxLength = element.getAttribute('data-max-length');

  if (maxLength !== null) {
    const parsed = parseInt(maxLength, 10);
    if (!Number.isNaN(parsed)) {
      constraints.maxLength = parsed;
    }
  }

  const pattern = element.getAttribute('data-pattern');
  if (pattern !== null) {
    constraints.pattern = new RegExp(pattern);
  }

  const validationType = element.getAttribute('data-validation-type');
  if (validationType !== null) {
    constraints.validationType = validationType;
  }

  return constraints;
}

function validateFieldConstraints(input: FormControl & HTMLElement, field: Element): boolean {
  const constraints = readFieldConstraints(input);
  const value = getControlTrimmedValue(input);

  if (value === '') {
    return true;
  }

  if (constraints.maxLength !== undefined && value.length > constraints.maxLength) {
    field.classList.add('zippio-field--error');
    field.querySelectorAll('.zippio-field__error').forEach(el => el.remove());
    field.insertAdjacentHTML(
      'beforeend',
      `<div class="zippio-field__error">Maximum length is ${constraints.maxLength} characters.</div>`
    );
    return false;
  }

  if (constraints.pattern !== undefined && !constraints.pattern.test(value)) {
    field.classList.add('zippio-field--error');
    field.querySelectorAll('.zippio-field__error').forEach(el => el.remove());
    field.insertAdjacentHTML('beforeend', '<div class="zippio-field__error">Please enter a valid value.</div>');
    return false;
  }

  if (
    (constraints.validationType === 'email' || input instanceof HTMLInputElement && input.type === 'email')
    && !isValidEmail(value)
  ) {
    field.classList.add('zippio-field--error');
    field.querySelectorAll('.zippio-field__error').forEach(el => el.remove());
    field.insertAdjacentHTML(
      'beforeend',
      '<div class="zippio-field__error">Please enter a valid email address.</div>'
    );
    return false;
  }

  return true;
}

export function clearValidationState(form: Element): void {
  form.querySelectorAll('.zippio-message').forEach(el => el.remove());
  form.querySelectorAll('.zippio-field--error').forEach(el => el.classList.remove('zippio-field--error'));
  form.querySelectorAll('.zippio-field__error').forEach(el => el.remove());
}

export function setupValidationClearing(form: Element): void {
  form.querySelectorAll('.zippio-field--required').forEach(field => {
    const input = getFieldControl(field);
    if (input) {
      input.addEventListener('input', () => {
        field.classList.remove('zippio-field--error');
      });
      input.addEventListener('change', () => {
        field.classList.remove('zippio-field--error');
      });
    }
  });
}

export function validateForm(form: Element): boolean {
  let valid = true;

  form.querySelectorAll('.zippio-field--required').forEach(field => {
    const input = getFieldControl(field);
    if (input) {
      if (input instanceof HTMLInputElement && (input.type === 'checkbox' || input.type === 'radio')) {
        if (!input.checked) {
          valid = false;
          field.classList.add('zippio-field--error');
        }
      } else if (getControlTrimmedValue(input) === '') {
        valid = false;
        field.classList.add('zippio-field--error');
      } else if (!validateFieldConstraints(input, field)) {
        valid = false;
      }
    }
  });

  form.querySelectorAll<HTMLInputElement>('input[type="email"], input[data-validation-type="email"]').forEach(input => {
    const field = input.closest('.zippio-field');
    if (!field) return;
    if (input.value.trim() !== '' && !validateFieldConstraints(input, field)) {
      valid = false;
    }
  });

  form.querySelectorAll<HTMLInputElement>('.zippio-input-file[data-max-files]').forEach(input => {
    const maxFiles = parseInt(input.dataset.maxFiles ?? '', 10) || 10;
    const field = input.closest('.zippio-field');
    if (!field || !input.files) return;
    if (input.files.length > maxFiles) {
      field.classList.add('zippio-field--error');
      field.insertAdjacentHTML('beforeend', `<div class="zippio-field__error">You can upload up to ${maxFiles} files only.</div>`);
      input.value = '';
      valid = false;
    }
  });

  if (!validateAddressFields(form)) {
    valid = false;
  }

  if (!validatePhoneFields(form)) {
    valid = false;
  }

  return valid;
}
