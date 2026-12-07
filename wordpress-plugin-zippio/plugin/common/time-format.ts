export type TimeDisplayFormat = '12' | '24';

export const DEFAULT_TIME_DISPLAY_FORMAT: TimeDisplayFormat = '12';

const TWENTY_FOUR_HOUR_RE = /^(\d{1,2}):(\d{2})$/;
const TWELVE_HOUR_RE = /^(\d{1,2}):(\d{2})\s*([AaPp][Mm])$/i;

export function timeInputPlaceholder(format: TimeDisplayFormat): string {
  return format === '24' ? 'HH:MM' : 'hh:mm AM';
}

export function parseTimeTo24Hour(raw: string, _preferredFormat: TimeDisplayFormat = '12'): string | null {
  const trimmed = raw.trim();
  if (trimmed === '') {
    return null;
  }

  const twelveHour = trimmed.match(TWELVE_HOUR_RE);
  if (twelveHour) {
    return normalizeHourMinuteTo24(
      Number.parseInt(twelveHour[1], 10),
      Number.parseInt(twelveHour[2], 10),
      twelveHour[3].toUpperCase().startsWith('P'),
    );
  }

  const twentyFourHour = trimmed.match(TWENTY_FOUR_HOUR_RE);
  if (twentyFourHour) {
    const hour = Number.parseInt(twentyFourHour[1], 10);
    const minute = Number.parseInt(twentyFourHour[2], 10);
    if (!isValid24HourClock(hour, minute)) {
      return null;
    }

    return padHourMinute(hour, minute);
  }

  return null;
}

export function formatTimeFrom24Hour(hm24: string, format: TimeDisplayFormat): string {
  const match = hm24.match(/^(\d{2}):(\d{2})$/);
  if (!match) {
    return hm24;
  }

  const hour24 = Number.parseInt(match[1], 10);
  const minute = Number.parseInt(match[2], 10);
  if (!isValid24HourClock(hour24, minute)) {
    return hm24;
  }

  if (format === '24') {
    return padHourMinute(hour24, minute);
  }

  const period = hour24 >= 12 ? 'PM' : 'AM';
  let hour12 = hour24 % 12;
  if (hour12 === 0) {
    hour12 = 12;
  }

  return `${hour12}:${String(minute).padStart(2, '0')} ${period}`;
}

function normalizeHourMinuteTo24(hour12: number, minute: number, isPm: boolean): string | null {
  if (hour12 < 1 || hour12 > 12 || minute < 0 || minute > 59) {
    return null;
  }

  let hour24 = hour12 % 12;
  if (isPm) {
    hour24 += 12;
  }

  return padHourMinute(hour24, minute);
}

function isValid24HourClock(hour: number, minute: number): boolean {
  return hour >= 0 && hour <= 23 && minute >= 0 && minute <= 59;
}

function padHourMinute(hour: number, minute: number): string {
  return `${String(hour).padStart(2, '0')}:${String(minute).padStart(2, '0')}`;
}