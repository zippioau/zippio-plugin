import { describe, expect, it } from 'vitest';
import {
  type BookingClockParts,
  isDateSelectable,
  isSlotBookable,
  parseBookingNow,
} from '../booking';

const rowNow = (clock: string): BookingClockParts => {
  const parsed = parseBookingNow(`2026-12-02T${clock}`);
  if (!parsed) {
    throw new Error('invalid test clock');
  }
  return parsed;
};

describe('booking slot rules', () => {
  it('matches row 1 afternoon slot rejection', () => {
    const now = rowNow('15:00:00');
    expect(isSlotBookable(2026, 12, 2, '09:00', 0, now)).toBe(false);
    expect(isSlotBookable(2026, 12, 3, '09:00', 0, now)).toBe(true);
  });

  it('matches row 4 twenty four hour boundary', () => {
    const now = rowNow('09:00:00');
    expect(isSlotBookable(2026, 12, 3, '09:00', 24, now)).toBe(true);
  });

  it('matches row 5 minute truncation', () => {
    const now = rowNow('09:00:30');
    expect(isSlotBookable(2026, 12, 2, '09:00', 0, now)).toBe(true);
  });

  it('matches row 6 no same day calendar rule', () => {
    const now = rowNow('08:00:00');
    expect(
      isDateSelectable(2026, 12, 2, [1, 2, 3, 4, 5], true, now, true),
    ).toBe(false);
    expect(
      isDateSelectable(2026, 12, 3, [1, 2, 3, 4, 5], true, now, true),
    ).toBe(true);
  });
});