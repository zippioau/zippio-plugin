import { describe, expect, it } from 'vitest';
import {
  type BookingClockParts,
  dateHasBookableSlotFromOptions,
  isDateSelectable,
  isSlotBookable,
  parseBookingNow,
} from '../booking';

const DEMO_SLOT_TIMES = ['09:00', '13:00'];
const DEMO_WEEKDAYS = [1, 2, 3, 4, 5];

const rowNow = (clock: string): BookingClockParts => {
  const parsed = parseBookingNow(`2026-12-02T${clock}`);
  if (!parsed) {
    throw new Error('invalid test clock');
  }
  return parsed;
};

function calendarSelectable(
  year: number,
  month: number,
  day: number,
  notice: number,
  noSameDay: boolean,
  now: BookingClockParts,
): boolean {
  const hasBookableSlot = dateHasBookableSlotFromOptions(
    year,
    month,
    day,
    DEMO_SLOT_TIMES,
    DEMO_WEEKDAYS,
    notice,
    now,
  );

  return isDateSelectable(year, month, day, DEMO_WEEKDAYS, noSameDay, now, hasBookableSlot);
}

describe('booking slot rules', () => {
  it('matches row 1 past slot today and calendar hides today', () => {
    const now = rowNow('15:00:00');
    expect(isSlotBookable(2026, 12, 2, '09:00', 0, now)).toBe(false);
    expect(isSlotBookable(2026, 12, 2, '13:00', 0, now)).toBe(false);
    expect(calendarSelectable(2026, 12, 2, 0, false, now)).toBe(false);
    expect(isSlotBookable(2026, 12, 3, '09:00', 0, now)).toBe(true);
    expect(calendarSelectable(2026, 12, 3, 0, false, now)).toBe(true);
  });

  it('matches row 2 tomorrow morning', () => {
    const now = rowNow('15:00:00');
    expect(isSlotBookable(2026, 12, 3, '09:00', 0, now)).toBe(true);
    expect(calendarSelectable(2026, 12, 3, 0, false, now)).toBe(true);
  });

  it('matches row 3 twenty four hour notice hides tomorrow', () => {
    const now = rowNow('15:00:00');
    expect(isSlotBookable(2026, 12, 3, '09:00', 24, now)).toBe(false);
    expect(isSlotBookable(2026, 12, 3, '13:00', 24, now)).toBe(false);
    expect(calendarSelectable(2026, 12, 3, 24, false, now)).toBe(false);
    expect(isSlotBookable(2026, 12, 4, '09:00', 24, now)).toBe(true);
    expect(calendarSelectable(2026, 12, 4, 24, false, now)).toBe(true);
  });

  it('matches row 4 twenty four hour boundary', () => {
    const now = rowNow('09:00:00');
    expect(isSlotBookable(2026, 12, 3, '09:00', 24, now)).toBe(true);
    expect(calendarSelectable(2026, 12, 3, 24, false, now)).toBe(true);
  });

  it('matches row 5 minute truncation', () => {
    const now = rowNow('09:00:30');
    expect(isSlotBookable(2026, 12, 2, '09:00', 0, now)).toBe(true);
    expect(calendarSelectable(2026, 12, 2, 0, false, now)).toBe(true);
  });

  it('matches row 6 no same day calendar rule', () => {
    const now = rowNow('08:00:00');
    expect(
      isDateSelectable(2026, 12, 2, DEMO_WEEKDAYS, true, now, true),
    ).toBe(false);
    expect(
      isDateSelectable(2026, 12, 3, DEMO_WEEKDAYS, true, now, true),
    ).toBe(true);
    expect(calendarSelectable(2026, 12, 3, 0, true, now)).toBe(true);
  });

  it('matches row 11 unpaired date stays selectable without slots', () => {
    const now = rowNow('08:00:00');
    expect(isDateSelectable(2026, 12, 2, DEMO_WEEKDAYS, false, now, true)).toBe(true);
  });
});