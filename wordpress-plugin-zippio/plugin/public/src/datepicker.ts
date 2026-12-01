import flatpickr from 'flatpickr';
import { dispatchChange } from './dom';

const DEFAULT_ENABLED_DAYS = [1, 2, 3, 4, 5, 6, 0];

function parseEnabledDays(raw: string, fallback: number[] = DEFAULT_ENABLED_DAYS): number[] {
  try {
    const parsed: unknown = JSON.parse(raw);
    if (Array.isArray(parsed) && parsed.every((day): day is number => typeof day === 'number')) {
      return parsed;
    }
  } catch {
    console.warn('Invalid enabled days format, using default');
  }

  return fallback;
}

function filterTimeOptionsByDay(datepickerField: HTMLElement, dayOfWeek: number): void {
  const form = datepickerField.closest('form');
  if (!form) return;

  form.querySelectorAll<HTMLSelectElement>('.js-cc-time').forEach(timeSelect => {
    const timeSelectWrapper = timeSelect.closest('.cc-select');
    if (!timeSelectWrapper) return;

    const dropdownItems = timeSelectWrapper.querySelectorAll('.cc-select-dropdown__item');
    const selectedItem = timeSelectWrapper.querySelector('.cc-select-dropdown__item--selected');
    let selectedItemStillValid = false;

    dropdownItems.forEach(item => {
      const el = item as HTMLElement;
      if (el.dataset.enabledDays) {
        const enabledDays = parseEnabledDays(el.dataset.enabledDays, []);
        if (enabledDays.length === 0 || enabledDays.includes(dayOfWeek)) {
          el.style.display = '';
          if (selectedItem && item === selectedItem) {
            selectedItemStillValid = true;
          }
        } else {
          el.style.display = 'none';
        }
      } else {
        el.style.display = '';
        if (selectedItem && item === selectedItem) {
          selectedItemStillValid = true;
        }
      }
    });

    if (selectedItem && !selectedItemStillValid) {
      const selectedEl = timeSelectWrapper.querySelector('.cc-select-selected');
      if (selectedEl) {
        selectedEl.innerHTML = timeSelect.dataset.placeholder || 'Select time...';
        selectedEl.classList.add('cc-select-selected--placeholder');
      }
      selectedItem.classList.remove('cc-select-dropdown__item--selected');

      timeSelect.selectedIndex = 0;
      dispatchChange(timeSelect);

      const field = timeSelect.closest('.cc-field');
      if (field) {
        field.querySelectorAll<HTMLElement>('.cc-field__note').forEach(el => el.style.display = 'none');
      }
    }
  });
}

export function initDatepickers(root: ParentNode): void {
  root.querySelectorAll<HTMLInputElement>('.js-cc-datepicker').forEach(input => {
    let enabledDays = DEFAULT_ENABLED_DAYS;

    if (input.dataset.enabledDays) {
      enabledDays = parseEnabledDays(input.dataset.enabledDays);
    }

    const config = {
      minDate: 'today',
      dateFormat: 'd/m/Y',
      enable: [
        function (date: Date) {
          return enabledDays.includes(date.getDay());
        }
      ],
      onChange: function (selectedDates: Date[]) {
        if (selectedDates.length > 0) {
          const selectedDate = selectedDates[0];
          const dayOfWeek = selectedDate.getDay();
          filterTimeOptionsByDay(input, dayOfWeek);
        }
      }
    };

    flatpickr(input, config);
  });
}
