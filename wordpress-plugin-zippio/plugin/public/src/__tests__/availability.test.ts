import { beforeEach, describe, expect, it, vi } from 'vitest';
import {
  AVAILABILITY_ERROR_MESSAGE,
  applyBlockingIntervalsToTimeSelect,
  initAvailabilityList,
  isSubmitBlockedByAvailability,
} from '../availability';
import { isDropdownItemHidden } from '../dropdown-item-visibility';
import { parseBookingNow } from '../booking';
import { submitForm } from '../submission';

const config = {
  ajax: {
    url: '/wp-admin/admin-ajax.php',
    nonce: 'test-nonce',
  },
  google_recaptcha: { enabled: 0, public_key: '' },
  places: { enabled: false },
} as ZippioSettings;

function buildDiaryForm(): HTMLFormElement {
  document.body.innerHTML = `
    <form class="zippio-form" data-diary-list="1" data-booking-now="2026-06-15T08:00:00">
      <input type="hidden" name="form_id" value="5" />
      <input class="js-zippio-datepicker" name="preferred_date" />
      <div class="zippio-select">
        <div class="zippio-select-dropdown">
          <div class="zippio-select-dropdown__item zippio-select-dropdown__item--selected" data-index="1"></div>
          <div class="zippio-select-dropdown__item" data-index="2"></div>
          <div class="zippio-select-dropdown__item" data-index="3"></div>
        </div>
        <hgroup class="zippio-select-selected">09:00</hgroup>
        <select class="js-zippio-select js-zippio-time" name="preferred_time" data-date-field="preferred_date" data-minimum-notice-hours="0" data-placeholder="Select time...">
          <option selected disabled></option>
          <option value="09:00" data-enabled-days="[1,2,3,4,5,6,0]">09:00</option>
          <option value="10:00" data-enabled-days="[1,2,3,4,5,6,0]">10:00</option>
          <option value="13:00" data-enabled-days="[1,2,3,4,5,6,0]">13:00</option>
        </select>
      </div>
      <button class="zippio-submit" type="submit">Send</button>
    </form>
  `;

  return document.querySelector('form') as HTMLFormElement;
}

describe('availability list UI', () => {
  beforeEach(() => {
    document.body.innerHTML = '';
    vi.restoreAllMocks();
    Element.prototype.scrollIntoView = vi.fn();
  });

  it('hides time options that are not enabled for the selected weekday', () => {
    const form = buildDiaryForm();
    const select = form.querySelector('select') as HTMLSelectElement;
    select.options[1]?.setAttribute('data-enabled-days', '[1]');
    select.options[2]?.setAttribute('data-enabled-days', '[2]');
    select.options[3]?.setAttribute('data-enabled-days', '[1]');
    form.querySelectorAll<HTMLElement>('.zippio-select-dropdown__item').forEach((item, index) => {
      const option = select.options[index + 1];
      if (option?.getAttribute('data-enabled-days')) {
        item.dataset.enabledDays = option.getAttribute('data-enabled-days') ?? '';
      }
    });

    const now = parseBookingNow('2026-06-15T08:00:00');
    if (!now) {
      throw new Error('invalid clock');
    }

    // Monday 2026-06-15
    applyBlockingIntervalsToTimeSelect(form, 'preferred_date', new Date(2026, 5, 15), [], now);

    const visibleValues = Array.from(form.querySelectorAll<HTMLElement>('.zippio-select-dropdown__item'))
      .filter((item) => !isDropdownItemHidden(item))
      .map((item) => select.options[Number.parseInt(item.dataset.index || '0', 10)]?.value ?? '')
      .filter(Boolean);

    expect(visibleValues).toEqual(expect.arrayContaining(['09:00', '13:00']));
    expect(visibleValues).not.toContain('10:00');
  });

  it('hides unavailable items even when dropdown items use display:flex !important', () => {
    const form = buildDiaryForm();
    const style = document.createElement('style');
    style.textContent =
      '.zippio-select-dropdown__item { display: flex !important; }' +
      '.zippio-select-dropdown__item--hidden { display: none !important; }';
    document.head.appendChild(style);

    const now = parseBookingNow('2026-06-15T08:00:00');
    if (!now) {
      throw new Error('invalid clock');
    }

    applyBlockingIntervalsToTimeSelect(form, 'preferred_date', new Date(2026, 5, 15), [
      { start: '2026-06-15 09:00:00', end: '2026-06-15 12:00:00' },
    ], now);

    const blocked = form.querySelector<HTMLElement>('.zippio-select-dropdown__item[data-index="1"]');
    expect(blocked).not.toBeNull();
    expect(isDropdownItemHidden(blocked!)).toBe(true);
    expect(getComputedStyle(blocked!).display).toBe('none');

    style.remove();
  });

  it('hides 09:00 and 10:00 for a 09:00-12:00 interval and leaves 13:00 visible', () => {
    const form = buildDiaryForm();
    const now = parseBookingNow('2026-06-15T08:00:00');
    if (!now) {
      throw new Error('invalid clock');
    }

    const selectedDate = new Date(2026, 5, 15);
    applyBlockingIntervalsToTimeSelect(form, 'preferred_date', selectedDate, [
      { start: '2026-06-15 09:00:00', end: '2026-06-15 12:00:00' },
    ], now);

    const dropdownItems = Array.from(form.querySelectorAll<HTMLElement>('.zippio-select-dropdown__item'));
    const visibleValues = dropdownItems
      .filter((item) => !isDropdownItemHidden(item))
      .map((item) => {
        const index = Number.parseInt(item.dataset.index || '0', 10);
        const select = form.querySelector('select') as HTMLSelectElement;

        return select?.options[index]?.value ?? '';
      })
      .filter(Boolean);

    expect(visibleValues).toContain('13:00');
    expect(visibleValues).not.toContain('09:00');
    expect(visibleValues).not.toContain('10:00');
  });

  it('clears a selected time that becomes blocked', () => {
    const form = buildDiaryForm();
    const now = parseBookingNow('2026-06-15T08:00:00');
    if (!now) {
      throw new Error('invalid clock');
    }

    const select = form.querySelector('select') as HTMLSelectElement;
    select.selectedIndex = 1;

    applyBlockingIntervalsToTimeSelect(form, 'preferred_date', new Date(2026, 5, 15), [
      { start: '2026-06-15 09:00:00', end: '2026-06-15 10:00:00' },
    ], now);

    expect(select.selectedIndex).toBe(0);
    expect(form.querySelector('.zippio-select-dropdown__item--selected')).toBeNull();
  });

  it('disables submit when list request fails and keeps it disabled after submit helper', async () => {
    const form = buildDiaryForm();
    const now = parseBookingNow('2026-06-15T08:00:00');
    if (!now) {
      throw new Error('invalid clock');
    }

    vi.stubGlobal(
      'fetch',
      vi.fn(async () => ({
        text: async () => JSON.stringify({ success: false, data: { message: AVAILABILITY_ERROR_MESSAGE } }),
      })),
    );

    await expect(initAvailabilityList(form, config, now)).rejects.toThrow(AVAILABILITY_ERROR_MESSAGE);
    expect(isSubmitBlockedByAvailability(form)).toBe(true);

    const btn = form.querySelector('.zippio-submit') as HTMLButtonElement;
    expect(btn.disabled).toBe(true);

    await submitForm(form, btn, config);
    expect(btn.disabled).toBe(true);
  });
});