export interface BookingClockParts {
  year: number;
  month: number;
  day: number;
  hour: number;
  minute: number;
  second: number;
}

function padBookingClockUnit(value: number): string {
  return String(value).padStart(2, '0');
}

export function formatBookingNow(date: Date = new Date()): string {
  return [
    date.getFullYear(),
    padBookingClockUnit(date.getMonth() + 1),
    padBookingClockUnit(date.getDate()),
  ].join('-')
    .concat(
      'T',
      [date.getHours(), date.getMinutes(), date.getSeconds()].map(padBookingClockUnit).join(':'),
    );
}

export function parseBookingNow(raw: string | undefined): BookingClockParts | null {
  if (!raw) {
    return null;
  }

  const match = raw.match(/^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2}):(\d{2})$/);
  if (!match) {
    return null;
  }

  return {
    year: Number(match[1]),
    month: Number(match[2]),
    day: Number(match[3]),
    hour: Number(match[4]),
    minute: Number(match[5]),
    second: Number(match[6]),
  };
}

export function civilDate(year: number, month: number, day: number): Date {
  return new Date(year, month - 1, day);
}

export function siteTodayDate(now: BookingClockParts): Date {
  return civilDate(now.year, now.month, now.day);
}

export function earliestBookableInstant(now: BookingClockParts, minimumNoticeHours: number): Date {
  const earliest = new Date(now.year, now.month - 1, now.day, now.hour, now.minute, 0);
  earliest.setHours(earliest.getHours() + minimumNoticeHours);
  return earliest;
}

export function slotStartDate(
  year: number,
  month: number,
  day: number,
  timeHm: string,
): Date | null {
  const match = timeHm.match(/^(\d{2}):(\d{2})$/);
  if (!match) {
    return null;
  }

  return new Date(year, month - 1, day, Number(match[1]), Number(match[2]), 0);
}

export function isSlotBookable(
  year: number,
  month: number,
  day: number,
  timeHm: string,
  minimumNoticeHours: number,
  now: BookingClockParts,
): boolean {
  const slot = slotStartDate(year, month, day, timeHm);
  if (!slot) {
    return false;
  }

  const earliest = earliestBookableInstant(now, minimumNoticeHours);
  return slot >= earliest;
}

export function dateHasBookableSlotFromOptions(
  year: number,
  month: number,
  day: number,
  optionTimes: string[],
  enabledDays: number[],
  minimumNoticeHours: number,
  now: BookingClockParts,
): boolean {
  const weekday = civilDate(year, month, day).getDay();
  if (enabledDays.length > 0 && !enabledDays.includes(weekday)) {
    return false;
  }

  return optionTimes.some((time) =>
    isSlotBookable(year, month, day, time, minimumNoticeHours, now),
  );
}

export function isDateSelectable(
  year: number,
  month: number,
  day: number,
  enabledDays: number[],
  noSameDay: boolean,
  now: BookingClockParts,
  hasBookableSlot: boolean,
): boolean {
  const today = siteTodayDate(now);
  const cell = civilDate(year, month, day);

  if (cell < today) {
    return false;
  }

  if (noSameDay && cell.getTime() === today.getTime()) {
    return false;
  }

  if (enabledDays.length > 0 && !enabledDays.includes(cell.getDay())) {
    return false;
  }

  if (!hasBookableSlot) {
    return false;
  }

  return true;
}