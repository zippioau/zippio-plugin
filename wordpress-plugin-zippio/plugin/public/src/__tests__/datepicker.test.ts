import { beforeEach, describe, expect, it, vi } from 'vitest';

const flatpickrMock = vi.hoisted(() => vi.fn());

vi.mock('flatpickr', () => ({
  default: flatpickrMock,
}));

import { initDatepickers, syncFlatpickrCalendarAppearance } from '../datepicker';

describe('initDatepickers', () => {
  beforeEach(() => {
    flatpickrMock.mockClear();
    document.body.innerHTML = `
      <div class="zippio-container">
        <div class="zippio-form" data-booking-now="2026-12-07T12:00:00">
          <div class="zippio-field" data-variable="preferred_date">
            <div class="zippio-field__input">
              <input
                class="zippio-input js-zippio-datepicker"
                type="text"
                name="preferred_date"
                data-enabled-days="[1,2,3,4,5,6,0]"
                data-no-same-day="0"
              />
            </div>
          </div>
        </div>
      </div>
    `;
  });

  it('uses flatpickr default positioning (no custom appendTo)', () => {
    initDatepickers(document);

    const config = flatpickrMock.mock.calls[0]?.[1] as { appendTo?: unknown };
    expect(config.appendTo).toBeUndefined();
  });

  it('syncs calendar appearance css variables from the form container', () => {
    const container = document.querySelector<HTMLElement>('.zippio-container')!;
    container.style.setProperty('--zippio-calendar-background', '#ABCDEF');
    const input = document.querySelector<HTMLInputElement>('.js-zippio-datepicker')!;
    const calendar = document.createElement('div');

    syncFlatpickrCalendarAppearance(input, calendar);

    expect(calendar.style.getPropertyValue('--zippio-calendar-background')).toBe('#ABCDEF');
  });

  it('registers onReady to sync calendar appearance tokens', () => {
    initDatepickers(document);

    const config = flatpickrMock.mock.calls[0]?.[1] as {
      onReady?: (dates: Date[], dateStr: string, instance: { calendarContainer: HTMLElement }) => void;
    };
    const calendar = document.createElement('div');
    const container = document.querySelector<HTMLElement>('.zippio-container')!;
    container.style.setProperty('--zippio-calendar-background', '#FEDCBA');
    const input = document.querySelector<HTMLInputElement>('.js-zippio-datepicker')!;

    expect(config.onReady).toBeTypeOf('function');
    config.onReady?.([], '', { calendarContainer: calendar });

    expect(calendar.style.getPropertyValue('--zippio-calendar-background')).toBe('#FEDCBA');
  });

  it('destroys an existing flatpickr instance before re-initializing', () => {
    const input = document.querySelector<HTMLInputElement>('.js-zippio-datepicker')!;
    const destroy = vi.fn();
    (input as HTMLInputElement & { _flatpickr?: { destroy(): void } })._flatpickr = { destroy };

    initDatepickers(document);

    expect(destroy).toHaveBeenCalledTimes(1);
    expect(flatpickrMock).toHaveBeenCalledTimes(1);
  });
});