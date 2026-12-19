import { parseAjaxResponse } from './ajax';
import { setDropdownItemHidden } from './dropdown-item-visibility';
import { dispatchChange } from './dom';
import { type BookingClockParts, isSlotBookable, slotStartDate } from './booking';

export const AVAILABILITY_ERROR_MESSAGE = "We couldn't check availability. Please try again.";

export type BlockingInterval = {
  start: string;
  end: string;
};

function parseEnabledDays(raw: string | undefined, fallback: number[]): number[] {
  if (!raw) {
    return fallback;
  }

  try {
    const parsed: unknown = JSON.parse(raw);
    if (Array.isArray(parsed) && parsed.every((day): day is number => typeof day === 'number')) {
      return parsed;
    }
  } catch {
    return fallback;
  }

  return fallback;
}

function parseCivilDateTime(value: string): Date | null {
  const match = value.match(/^(\d{4})-(\d{2})-(\d{2}) (\d{2}):(\d{2}):(\d{2})$/);
  if (!match) {
    return null;
  }

  return new Date(
    Number(match[1]),
    Number(match[2]) - 1,
    Number(match[3]),
    Number(match[4]),
    Number(match[5]),
    Number(match[6]),
  );
}

function offeredHourOverlapsInterval(
  year: number,
  month: number,
  day: number,
  timeHm: string,
  intervalStart: string,
  intervalEnd: string,
): boolean {
  const slotStart = slotStartDate(year, month, day, timeHm);
  if (!slotStart) {
    return false;
  }

  const slotEnd = new Date(slotStart.getTime());
  slotEnd.setHours(slotEnd.getHours() + 1);

  const startB = parseCivilDateTime(intervalStart);
  const endB = parseCivilDateTime(intervalEnd);
  if (!startB || !endB) {
    return false;
  }

  return slotStart < endB && slotEnd > startB;
}

export function isSubmitBlockedByAvailability(form: HTMLFormElement): boolean {
  return form.dataset.availabilityBlocked === '1';
}

export function applyBlockingIntervalsToTimeSelect(
  form: HTMLFormElement,
  dateFieldVariable: string,
  selectedDate: Date,
  intervals: BlockingInterval[],
  now: BookingClockParts,
): void {
  const year = selectedDate.getFullYear();
  const month = selectedDate.getMonth() + 1;
  const day = selectedDate.getDate();

  form.querySelectorAll<HTMLSelectElement>('.js-zippio-time').forEach((timeSelect) => {
    if ((timeSelect.dataset.dateField || '') !== dateFieldVariable) {
      return;
    }

    const timeSelectWrapper = timeSelect.closest('.zippio-select');
    if (!timeSelectWrapper) {
      return;
    }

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

      let visible = true;
      const enabledDaysRaw =
        el.dataset.enabledDays || nativeOption?.getAttribute('data-enabled-days') || undefined;
      if (enabledDaysRaw) {
        const enabledDays = parseEnabledDays(enabledDaysRaw, []);
        const weekday = selectedDate.getDay();
        if (enabledDays.length > 0 && !enabledDays.includes(weekday)) {
          visible = false;
        }
      }

      if (visible && !isSlotBookable(year, month, day, value, notice, now)) {
        visible = false;
      }

      if (visible) {
        const overlaps = intervals.some((interval) =>
          offeredHourOverlapsInterval(year, month, day, value, interval.start, interval.end),
        );
        if (overlaps) {
          visible = false;
        }
      }

      setDropdownItemHidden(el, !visible);
      if (visible && selectedItem && item === selectedItem) {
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

export function dateHasVisibleTimeAfterAvailability(
  form: HTMLFormElement,
  dateFieldVariable: string,
  year: number,
  month: number,
  day: number,
  now: BookingClockParts,
  intervals: BlockingInterval[],
): boolean {
  return Array.from(form.querySelectorAll<HTMLSelectElement>('.js-zippio-time')).some((select) => {
    if ((select.dataset.dateField || '') !== dateFieldVariable) {
      return false;
    }

    const notice = Number.parseInt(select.dataset.minimumNoticeHours || '0', 10);

    return Array.from(select.options).some((option) => {
      const value = option.value.trim();
      if (value === '') {
        return false;
      }

      if (option.dataset.enabledDays) {
        const enabledDays = parseEnabledDays(option.dataset.enabledDays, []);
        const weekday = new Date(year, month - 1, day).getDay();
        if (enabledDays.length > 0 && !enabledDays.includes(weekday)) {
          return false;
        }
      }

      if (!isSlotBookable(year, month, day, value, notice, now)) {
        return false;
      }

      return !intervals.some((interval) =>
        offeredHourOverlapsInterval(year, month, day, value, interval.start, interval.end),
      );
    });
  });
}

export async function initAvailabilityList(
  form: HTMLFormElement,
  config: ZippioSettings,
  _now: BookingClockParts,
): Promise<BlockingInterval[]> {
  if (form.dataset.diaryList !== '1') {
    return [];
  }

  const formIdInput = form.querySelector<HTMLInputElement>('input[name="form_id"]');
  if (!formIdInput) {
    return [];
  }

  const payload = new FormData();
  payload.append('action', 'zippio_slot_list');
  payload.append('nonce', config.ajax.nonce);
  payload.append('form_id', formIdInput.value);

  const submitButton = form.querySelector<HTMLButtonElement>('.zippio-submit');

  try {
    const response = await fetch(config.ajax.url, {
      method: 'POST',
      body: payload,
    });

    const result = parseAjaxResponse<{ intervals?: BlockingInterval[] }>(await response.text());

    if (!result.success || !result.data || !Array.isArray(result.data.intervals)) {
      form.dataset.availabilityBlocked = '1';
      if (submitButton) {
        submitButton.disabled = true;
      }
      throw new Error(AVAILABILITY_ERROR_MESSAGE);
    }

    return result.data.intervals;
  } catch {
    form.dataset.availabilityBlocked = '1';
    if (submitButton) {
      submitButton.disabled = true;
    }

    throw new Error(AVAILABILITY_ERROR_MESSAGE);
  }
}