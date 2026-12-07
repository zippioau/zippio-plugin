import {
  DEFAULT_TIME_DISPLAY_FORMAT,
  formatTimeFrom24Hour,
  parseTimeTo24Hour,
  timeInputPlaceholder,
  type TimeDisplayFormat,
} from '../../../common/time-format';

function readTimeFormat(field: HTMLElement): TimeDisplayFormat {
  const raw = field.querySelector<HTMLSelectElement>('.js-field-time-format')?.value;
  return raw === '24' ? '24' : DEFAULT_TIME_DISPLAY_FORMAT;
}

function sanitizeTypedTimeChars(value: string, format: TimeDisplayFormat): string {
  if (format === '24') {
    const digits = value.replace(/\D/g, '').slice(0, 4);
    if (digits.length <= 2) {
      return digits;
    }

    return `${digits.slice(0, 2)}:${digits.slice(2)}`;
  }

  const upper = value.toUpperCase();
  let cleaned = '';
  for (const char of upper) {
    if ((char >= '0' && char <= '9') || char === ':' || char === ' ') {
      cleaned += char;
      continue;
    }

    if ('APM'.includes(char)) {
      cleaned += char;
    }
  }

  return cleaned.slice(0, 11);
}

function finalizeTimeInputValue(raw: string, format: TimeDisplayFormat): string {
  const trimmed = raw.trim();
  if (trimmed === '') {
    return '';
  }

  const parsed24 = parseTimeTo24Hour(trimmed, format);
  if (parsed24) {
    return formatTimeFrom24Hour(parsed24, format);
  }

  return trimmed;
}

function bindTimeOptionInput(input: HTMLInputElement, format: TimeDisplayFormat): void {
  input.dataset.timeFormat = format;
  input.placeholder = timeInputPlaceholder(format);

  const existing = input.dataset.timeOptionBound === '1';
  if (existing) {
    return;
  }

  input.dataset.timeOptionBound = '1';

  input.addEventListener('input', () => {
    const activeFormat = (input.dataset.timeFormat as TimeDisplayFormat | undefined) ?? format;
    const sanitized = sanitizeTypedTimeChars(input.value, activeFormat);
    if (sanitized !== input.value) {
      input.value = sanitized;
    }
  });

  input.addEventListener('blur', () => {
    const activeFormat = (input.dataset.timeFormat as TimeDisplayFormat | undefined) ?? format;
    input.value = finalizeTimeInputValue(input.value, activeFormat);
  });
}

export function refreshTimeOptionInput(input: HTMLInputElement, format: TimeDisplayFormat): void {
  const parsed24 = parseTimeTo24Hour(input.value, '12') ?? parseTimeTo24Hour(input.value, '24');
  if (parsed24) {
    input.value = formatTimeFrom24Hour(parsed24, format);
  }

  input.dataset.timeFormat = format;
  input.placeholder = timeInputPlaceholder(format);
  bindTimeOptionInput(input, format);
}

export function initTimeOptionInputs(field: HTMLElement): void {
  const format = readTimeFormat(field);
  field.querySelectorAll<HTMLInputElement>('.js-option-value.zippio-form-field__option-input--time').forEach((input) => {
    refreshTimeOptionInput(input, format);
  });
}

export function syncTimeFieldFormat(field: HTMLElement, format: TimeDisplayFormat): void {
  field.querySelectorAll<HTMLInputElement>('.js-option-value.zippio-form-field__option-input--time').forEach((input) => {
    refreshTimeOptionInput(input, format);
  });
}

export { parseTimeTo24Hour };