import { afterEach, describe, expect, it } from 'vitest';
import { initCustomSelects } from '../custom-select';
import { dispatchChange } from '../dom';
import {
  ADDRESS_SELECTION_ERROR,
  hasValidAddressPlaceSelection,
  isValidEmail,
  readFieldConstraints,
  setFieldError,
  setupValidationClearing,
  validateAddressFieldSelection,
  validateForm,
} from '../validation';

const originalCrmConnect = window.zippio;

function setPlacesEnabled(enabled: boolean): void {
  window.zippio = {
    site_domain: 'example.com',
    ajax: { nonce: 'test', url: '/wp-admin/admin-ajax.php' },
    places: {
      enabled,
      country: 'us',
      actions: {
        autocomplete: 'zippio_places_autocomplete',
        place_details: 'zippio_places_place_details',
      },
    },
    google_recaptcha: { enabled: false, public_key: false },
  };
}

function createAddressField(options: {
  required?: boolean;
  autocompleteValue?: string;
  partsValue?: string;
  includeAutocomplete?: boolean;
  /** Match production DOM: hidden parts input before the visible address control */
  productionDomOrder?: boolean;
} = {}): HTMLDivElement {
  const field = document.createElement('div');
  field.className = options.required ? 'zippio-field zippio-field--required' : 'zippio-field';
  field.dataset.variable = 'address';

  const hidden = document.createElement('input');
  hidden.type = 'hidden';
  hidden.className = 'js-zippio-address-parts';
  hidden.value = options.partsValue ?? '{}';

  const appendHidden = () => field.appendChild(hidden);
  const appendAutocomplete = () => {
    if (options.includeAutocomplete === false) {
      return;
    }
    const autocomplete = document.createElement('div');
    autocomplete.className = 'js-zippio-address-autocomplete';
    Object.defineProperty(autocomplete, 'value', {
      get: () => options.autocompleteValue ?? '',
      configurable: true,
    });
    field.appendChild(autocomplete);
  };

  if (options.productionDomOrder) {
    appendHidden();
    appendAutocomplete();
  } else {
    appendAutocomplete();
    appendHidden();
  }

  return field;
}

function createFormWithAddressField(
  fieldOptions: Parameters<typeof createAddressField>[0] = {},
): HTMLFormElement {
  const form = document.createElement('form');
  form.className = 'zippio-form';
  form.dataset.id = '7';
  form.appendChild(createAddressField(fieldOptions));
  return form;
}

afterEach(() => {
  window.zippio = originalCrmConnect;
  document.body.innerHTML = '';
});

describe('isValidEmail', () => {
  it('accepts valid email addresses', () => {
    expect(isValidEmail('user@example.com')).toBe(true);
    expect(isValidEmail('  user@example.co.uk  ')).toBe(true);
  });

  it('rejects invalid email addresses', () => {
    expect(isValidEmail('')).toBe(false);
    expect(isValidEmail('not-an-email')).toBe(false);
    expect(isValidEmail('user@')).toBe(false);
    expect(isValidEmail('@example.com')).toBe(false);
  });
});

describe('hasValidAddressPlaceSelection', () => {
  it('accepts JSON with a non-empty place_id', () => {
    expect(hasValidAddressPlaceSelection('{"place_id":"ChIJtest","formatted_address":"1 Main St"}')).toBe(true);
  });

  it('rejects empty, default, or missing place_id', () => {
    expect(hasValidAddressPlaceSelection('')).toBe(false);
    expect(hasValidAddressPlaceSelection('{}')).toBe(false);
    expect(hasValidAddressPlaceSelection('{"formatted_address":"typed only"}')).toBe(false);
    expect(hasValidAddressPlaceSelection('{"place_id":""}')).toBe(false);
    expect(hasValidAddressPlaceSelection('not-json')).toBe(false);
  });

  it('rejects whitespace-only input and non-object JSON', () => {
    expect(hasValidAddressPlaceSelection('   ')).toBe(false);
    expect(hasValidAddressPlaceSelection('  {}  ')).toBe(false);
    expect(hasValidAddressPlaceSelection('[]')).toBe(false);
    expect(hasValidAddressPlaceSelection('"place_id"')).toBe(false);
  });

  it('rejects place_id that is only whitespace', () => {
    expect(hasValidAddressPlaceSelection('{"place_id":"   "}')).toBe(false);
  });

  it('accepts JSON with surrounding whitespace when place_id is valid', () => {
    expect(
      hasValidAddressPlaceSelection('  {"place_id":"ChIJtest","formatted_address":"1 Main St"}  '),
    ).toBe(true);
  });
});

describe('validateAddressFieldSelection', () => {
  it('passes when the field has no address autocomplete control', () => {
    const field = createAddressField({ includeAutocomplete: false });
    expect(validateAddressFieldSelection(field)).toBe(true);
  });

  it('passes when the autocomplete value is empty', () => {
    const field = createAddressField({ autocompleteValue: '', partsValue: '{}' });
    expect(validateAddressFieldSelection(field)).toBe(true);
    expect(field.classList.contains('zippio-field--error')).toBe(false);
  });

  it('fails and shows an error when text is entered without a Places selection', () => {
    const field = createAddressField({
      autocompleteValue: '123 Main St',
      partsValue: '{}',
    });

    expect(validateAddressFieldSelection(field)).toBe(false);
    expect(field.classList.contains('zippio-field--error')).toBe(true);
    const errorEl = field.querySelector('.zippio-field__error');
    expect(errorEl?.textContent).toBe(ADDRESS_SELECTION_ERROR);
  });

  it('fails when hidden parts contain malformed JSON', () => {
    const field = createAddressField({
      autocompleteValue: '123 Main St',
      partsValue: 'not-json',
    });

    expect(validateAddressFieldSelection(field)).toBe(false);
    expect(field.querySelector('.zippio-field__error')?.textContent).toBe(ADDRESS_SELECTION_ERROR);
  });

  it('passes and clears prior errors when place_id is present', () => {
    const field = createAddressField({
      autocompleteValue: '1 Main St',
      partsValue: '{"place_id":"ChIJvalid"}',
    });
    field.classList.add('zippio-field--error');
    const staleError = document.createElement('div');
    staleError.className = 'zippio-field__error';
    staleError.textContent = 'Stale';
    field.appendChild(staleError);

    expect(validateAddressFieldSelection(field)).toBe(true);
    expect(field.classList.contains('zippio-field--error')).toBe(false);
    expect(field.querySelectorAll('.zippio-field__error').length).toBe(0);
  });

  it('treats missing hidden parts input as no Places selection', () => {
    const field = document.createElement('div');
    field.className = 'zippio-field';
    const autocomplete = document.createElement('input');
    autocomplete.className = 'js-zippio-address-autocomplete';
    autocomplete.value = 'Typed address';
    field.appendChild(autocomplete);

    expect(validateAddressFieldSelection(field)).toBe(false);
  });
});

describe('validateForm address autocomplete integration', () => {
  it('skips address selection checks when places is disabled', () => {
    setPlacesEnabled(false);
    const form = createFormWithAddressField({
      required: true,
      autocompleteValue: 'Typed only',
      partsValue: '{}',
    });

    expect(validateForm(form)).toBe(true);
    expect(form.querySelector('.zippio-field--error')).toBeNull();
  });

  it('fails when autocomplete is enabled and address was typed without a selection', () => {
    setPlacesEnabled(true);
    const form = createFormWithAddressField({
      required: true,
      autocompleteValue: 'Typed only',
      partsValue: '{}',
      productionDomOrder: true,
    });

    expect(validateForm(form)).toBe(false);
    const field = form.querySelector('.zippio-field')!;
    expect(field.classList.contains('zippio-field--error')).toBe(true);
    expect(field.querySelector('.zippio-field__error')?.textContent).toBe(ADDRESS_SELECTION_ERROR);
  });

  it('passes when autocomplete is enabled and a suggestion was selected', () => {
    setPlacesEnabled(true);
    const form = createFormWithAddressField({
      required: true,
      autocompleteValue: '1 Main St',
      partsValue: '{"place_id":"ChIJselected","formatted_address":"1 Main St"}',
      productionDomOrder: true,
    });

    expect(validateForm(form)).toBe(true);
    expect(form.querySelector('.zippio-field--error')).toBeNull();
  });

  it('does not run Places validation on fields without an address autocomplete', () => {
    setPlacesEnabled(true);
    const form = document.createElement('form');
    const field = document.createElement('div');
    field.className = 'zippio-field zippio-field--required';
    const input = document.createElement('input');
    input.value = 'hello';
    field.appendChild(input);
    form.appendChild(field);

    expect(validateForm(form)).toBe(true);
  });

  it('fails required check before Places when address autocomplete is empty', () => {
    setPlacesEnabled(true);
    const form = createFormWithAddressField({
      required: true,
      autocompleteValue: '',
      partsValue: '{}',
      productionDomOrder: true,
    });

    expect(validateForm(form)).toBe(false);
    const field = form.querySelector('.zippio-field')!;
    const control = field.querySelector('.js-zippio-address-autocomplete') as HTMLElement;
    const errorEl = field.querySelector('.zippio-field__error');
    expect(field.classList.contains('zippio-field--error')).toBe(true);
    expect(errorEl?.textContent).toBe('This field is required.');
    expect(errorEl?.getAttribute('role')).toBe('alert');
    expect(errorEl?.id).toBe('zippio-form-7-address-error');
    expect(control.getAttribute('aria-invalid')).toBe('true');
    expect(control.getAttribute('aria-describedby')).toBe('zippio-form-7-address-error');
  });

  it('leaves no field error element before validation runs', () => {
    const form = createFormWithAddressField({
      required: true,
      autocompleteValue: '',
      partsValue: '{}',
      productionDomOrder: true,
    });
    const field = form.querySelector('.zippio-field')!;

    expect(field.querySelector('.zippio-field__error')).toBeNull();
  });

  it('uses data-label for required empty fields', () => {
    const form = document.createElement('form');
    form.className = 'zippio-form';
    form.dataset.id = '4';
    const field = document.createElement('div');
    field.className = 'zippio-field zippio-field--required';
    field.dataset.variable = 'name';
    field.dataset.label = 'Name';
    const input = document.createElement('input');
    input.id = 'zippio-form-4-name';
    field.appendChild(input);
    form.appendChild(field);
    document.body.appendChild(form);

    expect(validateForm(form)).toBe(false);
    expect(field.querySelector('.zippio-field__error')?.textContent).toBe('Name is required.');
  });

  it('validates required time against canonical select value, not 12-hour trigger label', () => {
    const form = document.createElement('form');
    form.className = 'zippio-form';
    form.dataset.id = '4';
    const field = document.createElement('div');
    field.className = 'zippio-field zippio-field--required';
    field.dataset.variable = 'time_slot';
    field.innerHTML = `
      <select id="zippio-form-4-time_slot" class="js-zippio-select js-zippio-time" name="time_slot" aria-required="true" data-pattern="^\\d{2}:\\d{2}$">
        <option selected disabled></option>
        <option value="09:00">9:00 AM</option>
      </select>
    `;
    form.appendChild(field);
    document.body.appendChild(form);
    initCustomSelects(field);

    const select = field.querySelector('select') as HTMLSelectElement;
    const trigger = field.querySelector('.zippio-select-selected') as HTMLElement;
    select.selectedIndex = 1;
    trigger.textContent = '9:00 AM';
    trigger.classList.remove('zippio-select-selected--placeholder');

    expect(trigger.textContent).toBe('9:00 AM');
    expect(select.value).toBe('09:00');
    expect(validateForm(form)).toBe(true);
  });

  it('clears field errors when a custom select dispatches change', () => {
    const form = document.createElement('form');
    form.className = 'zippio-form';
    form.dataset.id = '4';
    const field = document.createElement('div');
    field.className = 'zippio-field zippio-field--required';
    field.dataset.variable = 'service';
    field.innerHTML = `
      <select id="zippio-form-4-service" class="js-zippio-select" name="service" aria-required="true">
        <option selected disabled></option>
        <option value="a">Option A</option>
      </select>
    `;
    form.appendChild(field);
    document.body.appendChild(form);
    initCustomSelects(field);
    setupValidationClearing(form);
    setFieldError(field, 'Service is required.');

    const trigger = field.querySelector('.zippio-select-selected') as HTMLElement;
    expect(trigger.getAttribute('aria-invalid')).toBe('true');

    const select = field.querySelector('select') as HTMLSelectElement;
    select.selectedIndex = 1;
    dispatchChange(select);

    expect(field.querySelector('.zippio-field__error')).toBeNull();
    expect(trigger.getAttribute('aria-invalid')).toBeNull();
    expect(trigger.getAttribute('aria-describedby')).toBeNull();
  });
});

describe('readFieldConstraints', () => {
  it('reads max length and validation type from markup', () => {
    const input = document.createElement('input');
    input.setAttribute('data-max-length', '10000');
    input.setAttribute('data-validation-type', 'email');

    expect(readFieldConstraints(input)).toEqual({
      maxLength: 10000,
      validationType: 'email',
    });
  });

  it('reads pattern constraints from markup', () => {
    const input = document.createElement('input');
    input.setAttribute('data-pattern', '^\\d{2}:\\d{2}$');

    expect(readFieldConstraints(input).pattern?.test('09:30')).toBe(true);
    expect(readFieldConstraints(input).pattern?.test('invalid')).toBe(false);
  });
});
