export type TimeDisplayFormat = '12' | '24';

export const DEFAULT_TIME_DISPLAY_FORMAT: TimeDisplayFormat = '12';

const TWENTY_FOUR_HOUR_RE = /^(\d{1,2}):(\d{2})$/;
const TWELVE_HOUR_RE = /^(\d{1,2}):(\d{2})\s*([AaPp][Mm])$/i;

export function timeInputPlaceholder(format: TimeDisplayFormat): string {
  return format === '24' ? 'HH:MM' : 'hh:mm';
}

export type TwelveHourPeriod = 'AM' | 'PM';

export function splitTwelveHourFromCanonical(hm24: string): { clock: string; period: TwelveHourPeriod } | null {
  const formatted = formatTimeFrom24Hour(hm24, '12');
  const match = formatted.match(/^(\d{1,2}:\d{2})\s+(AM|PM)$/);
  if (!match) {
    return null;
  }

  return {
    clock: match[1],
    period: match[2] as TwelveHourPeriod,
  };
}

export function combineTwelveHourEditorParts(clock: string, period: TwelveHourPeriod): string {
  const trimmedClock = clock.trim();
  if (trimmedClock === '') {
    return '';
  }

  return `${trimmedClock} ${period}`;
}

export function maskTimeInputValue(raw: string, format: TimeDisplayFormat): string {
  if (format === '24') {
    const digits = raw.replace(/\D/g, '').slice(0, 4);
    if (digits.length <= 2) {
      return digits;
    }

    return `${digits.slice(0, 2)}:${digits.slice(2)}`;
  }

  const digits = raw.replace(/\D/g, '').slice(0, 4);
  return formatTwelveHourDigits(digits);
}

function formatTwelveHourDigits(digits: string): string {
  const raw = digits.replace(/\D/g, '').slice(0, 4);
  if (raw === '') {
    return '';
  }

  if (raw === '0') {
    return '0';
  }

  let normalized = raw;
  if (normalized.length > 1 && normalized.startsWith('0')) {
    normalized = normalized.replace(/^0+/, '') || '0';
    if (normalized === '0') {
      return '0';
    }
  }

  if (normalized.length === 1) {
    return normalized;
  }

  if (normalized.length === 2) {
    const first = normalized.charCodeAt(0) - 48;
    if (first >= 2 && first <= 9) {
      return `${normalized[0]}:${normalized[1]}`;
    }

    return `${normalized[0]}:${normalized[1]}`;
  }

  if (normalized.length === 3) {
    const twoDigitHour = Number.parseInt(normalized.slice(0, 2), 10);
    if (twoDigitHour === 10 && normalized[2] !== '0') {
      return `10:${normalized[2]}`;
    }

    if (twoDigitHour === 11 || twoDigitHour === 12) {
      return `${normalized.slice(0, 2)}:${normalized[2]}`;
    }

    return `${normalized[0]}:${normalized.slice(1)}`;
  }

  const twoDigitHour = Number.parseInt(normalized.slice(0, 2), 10);
  if (twoDigitHour >= 10 && twoDigitHour <= 12) {
    return `${normalized.slice(0, 2)}:${normalized.slice(2, 4)}`;
  }

  return `${normalized[0]}:${normalized.slice(1, 3)}`;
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

/** Ascending sort for canonical HH:MM values; invalid values sort after valid ones. */
export function compareCanonicalTimeOptionValues(a: string, b: string): number {
  const toMinutes = (value: string): number | null => {
    const match = value.match(/^(\d{2}):(\d{2})$/);
    if (!match) {
      return null;
    }

    return Number.parseInt(match[1], 10) * 60 + Number.parseInt(match[2], 10);
  };

  const minutesA = toMinutes(a);
  const minutesB = toMinutes(b);

  if (minutesA !== null && minutesB !== null) {
    return minutesA - minutesB;
  }

  if (minutesA !== null) {
    return -1;
  }

  if (minutesB !== null) {
    return 1;
  }

  return a.localeCompare(b);
}