import { escapeHtml, qsa } from '../dom';

export interface AppointmentDateOption {
  variable: string;
  label: string;
}

export function collectAppointmentDateOptions(): AppointmentDateOption[] {
  const dates: AppointmentDateOption[] = [];

  qsa<HTMLElement>('.js-form-field').forEach((fieldEl) => {
    if (fieldEl.dataset.fieldType !== 'date') {
      return;
    }

    const variable = (fieldEl.querySelector<HTMLInputElement>('.js-field-variable')?.value || '').trim();
    if (variable === '') {
      return;
    }

    const label =
      (fieldEl.querySelector<HTMLInputElement>('.js-field-label')?.value || '').trim() || variable;
    dates.push({ variable, label });
  });

  return dates;
}

export function refreshAppointmentDateSelects(): void {
  const dateOptions = collectAppointmentDateOptions();
  const showSelect = dateOptions.length >= 2;

  qsa<HTMLElement>('.js-form-field[data-field-type="time"]').forEach((timeField) => {
    const wrap = timeField.querySelector<HTMLElement>('.js-field-date-variable-wrap');
    const select = timeField.querySelector<HTMLSelectElement>('.js-field-date-variable');
    if (!wrap || !select) {
      return;
    }

    wrap.hidden = !showSelect;
    if (!showSelect) {
      return;
    }

    const previousValue = select.value;
    const initialValue = select.dataset.initialDateVariable || '';

    select.innerHTML = dateOptions
      .map(
        (option) =>
          `<option value="${escapeHtml(option.variable)}">${escapeHtml(option.label)}</option>`,
      )
      .join('');

    const validVariables = new Set(dateOptions.map((option) => option.variable));
    let nextValue = '';
    if (previousValue !== '' && validVariables.has(previousValue)) {
      nextValue = previousValue;
    } else if (initialValue !== '' && validVariables.has(initialValue)) {
      nextValue = initialValue;
    } else if (dateOptions.length > 0) {
      nextValue = dateOptions[0].variable;
    }

    select.value = nextValue;
  });
}