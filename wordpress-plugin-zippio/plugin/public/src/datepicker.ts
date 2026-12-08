import flatpickr from 'flatpickr';
import {
  type BlockingInterval,
  applyBlockingIntervalsToTimeSelect,
  dateHasVisibleTimeAfterAvailability,
} from './availability';
import {
  type BookingClockParts,
  isDateSelectable,
  isSlotBookable,
  siteTodayDate,
} from './booking';
import { setDropdownItemHidden } from './dropdown-item-visibility';
import { dispatchChange } from './dom';
import { getZippioFormBookingNow, resolveZippioFormRoot } from './form-root';

const DEFAULT_ENABLED_DAYS = [1, 2, 3, 4, 5, 6, 0];

function getDateFieldVariable(input: HTMLInputElement): string {
  return input.name || input.dataset.fieldVariable || '';
}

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

function dateHasBookableSlotForField(
  form: HTMLElement,
  dateFieldVariable: string,
  year: number,
  month: number,
  day: number,
  now: BookingClockParts,
  intervals: BlockingInterval[],
): boolean {
  const pairedTimeSelects = Array.from(form.querySelectorAll<HTMLSelectElement>('.js-zippio-time')).filter(
    (select) => (select.dataset.dateField || '') === dateFieldVariable,
  );

  if (pairedTimeSelects.length === 0) {
    return true;
  }

  if (intervals.length > 0) {
    return dateHasVisibleTimeAfterAvailability(form, dateFieldVariable, year, month, day, now, intervals);
  }

  return pairedTimeSelects.some((select) => {
    const notice = Number.parseInt(select.dataset.minimumNoticeHours || '0', 10);
    return Array.from(select.options).some((option) => {
      const value = option.value.trim();
      if (value === '') {
        return false;
      }

      const enabledDays = option.dataset.enabledDays
        ? parseEnabledDays(option.dataset.enabledDays, [])
        : DEFAULT_ENABLED_DAYS;
      const weekday = civilDate(year, month, day).getDay();
      if (enabledDays.length > 0 && !enabledDays.includes(weekday)) {
        return false;
      }

      return isSlotBookable(year, month, day, value, notice, now);
    });
  });
}

function civilDate(year: number, month: number, day: number): Date {
  return new Date(year, month - 1, day);
}

function filterTimeOptionsForPairedDate(
  datepickerField: HTMLInputElement,
  selectedDate: Date,
  now: BookingClockParts,
  intervals: BlockingInterval[],
): void {
  const form = resolveZippioFormRoot(datepickerField);
  if (!form) return;

  const dateVariable = getDateFieldVariable(datepickerField);
  if (intervals.length > 0) {
    applyBlockingIntervalsToTimeSelect(form, dateVariable, selectedDate, intervals, now);
    return;
  }

  const year = selectedDate.getFullYear();
  const month = selectedDate.getMonth() + 1;
  const day = selectedDate.getDate();

  form.querySelectorAll<HTMLSelectElement>('.js-zippio-time').forEach((timeSelect) => {
    if ((timeSelect.dataset.dateField || '') !== dateVariable) {
      return;
    }

    const timeSelectWrapper = timeSelect.closest('.zippio-select');
    if (!timeSelectWrapper) return;

    const notice = Number.parseInt(timeSelect.dataset.minimumNoticeHours || '0', 10);
    const dropdownItems = timeSelectWrapper.querySelectorAll('.zippio-select-dropdown__item');
    const selectedItem = timeSelectWrapper.querySelector('.zippio-select-dropdown__item--selected');
    let selectedItemStillValid = false;

    dropdownItems.forEach((item) => {
      const el = item as HTMLElement;
      const optionIndex = Number.parseInt(el.dataset.index || '0', 10);
      const nativeOption = optionIndex > 0 ? timeSelect.options[optionIndex] : null;
      const value = nativeOption?.value || '';
      if (value === '') {
        setDropdownItemHidden(el, true);
        return;
      }

      let bookable = true;
      const enabledDaysRaw =
        el.dataset.enabledDays || nativeOption?.getAttribute('data-enabled-days') || undefined;
      if (enabledDaysRaw) {
        const enabledDays = parseEnabledDays(enabledDaysRaw, []);
        const weekday = selectedDate.getDay();
        if (enabledDays.length > 0 && !enabledDays.includes(weekday)) {
          bookable = false;
        }
      }

      if (bookable && !isSlotBookable(year, month, day, value, notice, now)) {
        bookable = false;
      }

      setDropdownItemHidden(el, !bookable);
      if (bookable && selectedItem && item === selectedItem) {
        selectedItemStillValid = true;
      }
    });

    if (selectedItem && !selectedItemStillValid) {
      const selectedEl = timeSelectWrapper.querySelector('.zippio-select-selected');
      if (selectedEl) {
        selectedEl.innerHTML = timeSelect.dataset.placeholder || 'Select time...';
        selectedEl.classList.add('zippio-select-selected--placeholder');
      }
      selectedItem.classList.remove('zippio-select-dropdown__item--selected');

      timeSelect.selectedIndex = 0;
      dispatchChange(timeSelect);

      const field = timeSelect.closest('.zippio-field');
      if (field) {
        field.querySelectorAll<HTMLElement>('.zippio-field__note').forEach((el) => (el.style.display = 'none'));
      }
    }
  });
}

type DatepickerInput = HTMLInputElement & { _flatpickr?: { destroy(): void } };

export const FLATPICKR_CALENDAR_APPEARANCE_VARS = [
  '--zippio-calendar-background',
  '--zippio-calendar-day-selected-background',
  '--zippio-calendar-day-selected-color',
  '--zippio-calendar-day-today-background',
  '--zippio-calendar-day-today-color',
  '--zippio-calendar-day-hover-background',
  '--zippio-calendar-day-hover-color',
] as const;

/** Copy appearance tokens from the form container onto the body-mounted calendar. */
export function syncFlatpickrCalendarAppearance(input: HTMLElement, calendar: HTMLElement): void {
  const container = input.closest('.zippio-container');
  if (!container) {
    return;
  }

  const containerStyle = getComputedStyle(container);
  for (const varName of FLATPICKR_CALENDAR_APPEARANCE_VARS) {
    const value = containerStyle.getPropertyValue(varName).trim();
    if (value !== '') {
      calendar.style.setProperty(varName, value);
    }
  }
}

export function initDatepickers(root: ParentNode, intervals: BlockingInterval[] = []): void {
  root.querySelectorAll<DatepickerInput>('.js-zippio-datepicker').forEach((input) => {
    if (input._flatpickr) {
      input._flatpickr.destroy();
    }
    const form = resolveZippioFormRoot(input);
    const now = getZippioFormBookingNow(input);
    if (!now) {
      return;
    }

    const enabledDays = input.dataset.enabledDays
      ? parseEnabledDays(input.dataset.enabledDays)
      : DEFAULT_ENABLED_DAYS;
    const noSameDay = input.dataset.noSameDay === '1';
    const siteToday = siteTodayDate(now);
    const dateFieldVariable = getDateFieldVariable(input);

    const config = {
      minDate: siteToday,
      dateFormat: 'd/m/Y',
      enable: [
        function (date: Date) {
          const year = date.getFullYear();
          const month = date.getMonth() + 1;
          const day = date.getDate();
          const hasBookableSlot = form
            ? dateHasBookableSlotForField(form, dateFieldVariable, year, month, day, now, intervals)
            : true;

          return isDateSelectable(year, month, day, enabledDays, noSameDay, now, hasBookableSlot);
        },
      ],
      onChange: function (selectedDates: Date[]) {
        if (selectedDates.length > 0) {
          filterTimeOptionsForPairedDate(input, selectedDates[0], now, intervals);
        }
      },
      onReady: function (_selectedDates, _dateStr, instance) {
        syncFlatpickrCalendarAppearance(input, instance.calendarContainer);
      },
      onOpen: function (_selectedDates, _dateStr, instance) {
        syncFlatpickrCalendarAppearance(input, instance.calendarContainer);
      },
    };

    flatpickr(input, config);
  });
}

export {
  earliestBookableInstant,
  isDateSelectable,
  isSlotBookable,
  parseBookingNow,
  siteTodayDate,
} from './booking';