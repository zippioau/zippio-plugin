import {
  DEFAULT_TIME_DISPLAY_FORMAT,
  formatTimeFrom24Hour,
  maskTimeInputValue,
  parseTimeTo24Hour,
  splitTwelveHourFromCanonical,
  combineTwelveHourEditorParts,
  timeInputPlaceholder,
  type TimeDisplayFormat,
  type TwelveHourPeriod,
} from '../../../common/time-format';

function readTimeFormat(field: HTMLElement): TimeDisplayFormat {
  const raw = field.querySelector<HTMLSelectElement>('.js-field-time-format')?.value;
  return raw === '24' ? '24' : DEFAULT_TIME_DISPLAY_FORMAT;
}

function readPeriodSelect(optionItem: HTMLElement): TwelveHourPeriod {
  const value = optionItem.querySelector<HTMLSelectElement>('.js-option-time-period')?.value;
  return value === 'PM' ? 'PM' : 'AM';
}

function setPeriodSelectVisibility(optionItem: HTMLElement, format: TimeDisplayFormat): void {
  const periodSelect = optionItem.querySelector<HTMLSelectElement>('.js-option-time-period');
  if (!periodSelect) {
    return;
  }

  periodSelect.hidden = format === '24';
}

function finalizeClockInput(input: HTMLInputElement, format: TimeDisplayFormat): void {
  const optionItem = input.closest<HTMLElement>('.js-option-item');
  const trimmed = input.value.trim();
  if (trimmed === '') {
    input.value = '';
    return;
  }

  const masked = maskTimeInputValue(trimmed, format);
  if (format === '12' && optionItem) {
    const combined = combineTwelveHourEditorParts(masked, readPeriodSelect(optionItem));
    const parsed24 = parseTimeTo24Hour(combined, '12');
    if (parsed24) {
      const split = splitTwelveHourFromCanonical(parsed24);
      if (split) {
        input.value = split.clock;
        const periodSelect = optionItem.querySelector<HTMLSelectElement>('.js-option-time-period');
        if (periodSelect) {
          periodSelect.value = split.period;
        }
        return;
      }
    }
  }

  const parsed24 = parseTimeTo24Hour(masked, format);
  if (parsed24) {
    input.value = formatTimeFrom24Hour(parsed24, format);
    return;
  }

  input.value = masked;
}

function bindTimeOptionClockInput(input: HTMLInputElement, format: TimeDisplayFormat): void {
  input.dataset.timeFormat = format;
  input.placeholder = timeInputPlaceholder(format);

  if (input.dataset.timeOptionBound === '1') {
    return;
  }

  input.dataset.timeOptionBound = '1';

  input.addEventListener('input', () => {
    const activeFormat = (input.dataset.timeFormat as TimeDisplayFormat | undefined) ?? format;
    const masked = maskTimeInputValue(input.value, activeFormat);
    if (masked !== input.value) {
      input.value = masked;
    }
  });

  input.addEventListener('blur', () => {
    const activeFormat = (input.dataset.timeFormat as TimeDisplayFormat | undefined) ?? format;
    finalizeClockInput(input, activeFormat);
  });
}

function refreshTimeOptionRow(optionItem: HTMLElement, format: TimeDisplayFormat): void {
  const clockInput = optionItem.querySelector<HTMLInputElement>('.js-option-time-clock');
  if (!clockInput) {
    return;
  }

  const period = readPeriodSelect(optionItem);
  const combined =
    format === '12'
      ? combineTwelveHourEditorParts(clockInput.value, period)
      : clockInput.value;
  const parsed24 = parseTimeTo24Hour(combined, '12') ?? parseTimeTo24Hour(clockInput.value, '24');

  if (parsed24) {
    if (format === '12') {
      const split = splitTwelveHourFromCanonical(parsed24);
      if (split) {
        clockInput.value = split.clock;
        const periodSelect = optionItem.querySelector<HTMLSelectElement>('.js-option-time-period');
        if (periodSelect) {
          periodSelect.value = split.period;
        }
      }
    } else {
      clockInput.value = formatTimeFrom24Hour(parsed24, '24');
    }
  }

  setPeriodSelectVisibility(optionItem, format);
  clockInput.dataset.timeFormat = format;
  clockInput.placeholder = timeInputPlaceholder(format);
  bindTimeOptionClockInput(clockInput, format);
}

export function refreshTimeOptionInput(input: HTMLInputElement, format: TimeDisplayFormat): void {
  const optionItem = input.closest<HTMLElement>('.js-option-item');
  if (optionItem) {
    refreshTimeOptionRow(optionItem, format);
  }
}

export function initTimeOptionInputs(field: HTMLElement): void {
  const format = readTimeFormat(field);
  field.querySelectorAll<HTMLElement>('.js-option-item').forEach((optionItem) => {
    if (optionItem.querySelector('.js-option-time-clock')) {
      refreshTimeOptionRow(optionItem, format);
    }
  });
}

export function syncTimeFieldFormat(field: HTMLElement, format: TimeDisplayFormat): void {
  field.querySelectorAll<HTMLElement>('.js-option-item').forEach((optionItem) => {
    if (optionItem.querySelector('.js-option-time-clock')) {
      refreshTimeOptionRow(optionItem, format);
    }
  });
}

export function readTimeOptionValueFromDom(optionItem: HTMLElement, timeFormat: TimeDisplayFormat): string {
  const clock = optionItem.querySelector<HTMLInputElement>('.js-option-time-clock')?.value.trim() ?? '';
  if (clock === '') {
    return '';
  }

  if (timeFormat === '12') {
    return combineTwelveHourEditorParts(clock, readPeriodSelect(optionItem));
  }

  return clock;
}

export { parseTimeTo24Hour };