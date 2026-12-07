import { compareCanonicalTimeOptionValues, parseTimeTo24Hour, type TimeDisplayFormat } from '../../../common/time-format';
import { qsa } from '../dom';
import { readTimeOptionValueFromDom } from './time-option-input';

function readTimeFormat(fieldEl: HTMLElement): TimeDisplayFormat {
  return fieldEl.querySelector<HTMLSelectElement>('.js-field-time-format')?.value === '24' ? '24' : '12';
}

function timeOptionSortKey(optionEl: HTMLElement, timeFormat: TimeDisplayFormat): string {
  const raw = readTimeOptionValueFromDom(optionEl, timeFormat);
  if (raw === '') {
    return '';
  }

  return parseTimeTo24Hour(raw, timeFormat) ?? raw;
}

function compareTimeOptionElements(a: HTMLElement, b: HTMLElement, timeFormat: TimeDisplayFormat): number {
  const keyA = timeOptionSortKey(a, timeFormat);
  const keyB = timeOptionSortKey(b, timeFormat);

  if (keyA === '' && keyB === '') {
    return 0;
  }

  if (keyA === '') {
    return 1;
  }

  if (keyB === '') {
    return -1;
  }

  return compareCanonicalTimeOptionValues(keyA, keyB);
}

export function sortTimePickerOptionsInField(fieldEl: HTMLElement): void {
  const optionsList = fieldEl.querySelector<HTMLElement>('.js-options-list');
  if (!optionsList) {
    return;
  }

  const items = Array.from(optionsList.querySelectorAll<HTMLElement>(':scope > .js-option-item'));
  if (items.length < 2) {
    return;
  }

  const timeFormat = readTimeFormat(fieldEl);
  items.sort((a, b) => compareTimeOptionElements(a, b, timeFormat));
  items.forEach((item) => {
    optionsList.appendChild(item);
  });
}

export function sortAllTimePickerOptions(root: ParentNode = document): void {
  qsa<HTMLElement>('.js-form-field[data-field-type="time"]', root).forEach(sortTimePickerOptionsInField);
}