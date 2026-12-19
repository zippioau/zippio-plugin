import {
  formatTimeFrom24Hour,
  parseTimeTo24Hour,
  splitTwelveHourFromCanonical,
  timeInputPlaceholder,
  type TimeDisplayFormat,
  type TwelveHourPeriod,
} from '../../../common/time-format';
import { escapeHtml } from '../dom';

function resolveClockAndPeriod(storedValue: string, timeFormat: TimeDisplayFormat): { clock: string; period: TwelveHourPeriod } {
  if (storedValue === '') {
    return { clock: '', period: 'AM' };
  }

  const parsed24 = parseTimeTo24Hour(storedValue, '12') ?? parseTimeTo24Hour(storedValue, '24');
  if (timeFormat === '24') {
    return {
      clock: parsed24 ? formatTimeFrom24Hour(parsed24, '24') : storedValue,
      period: 'AM',
    };
  }

  if (parsed24) {
    const split = splitTwelveHourFromCanonical(parsed24);
    if (split) {
      return split;
    }
  }

  return { clock: storedValue, period: 'AM' };
}

export function buildTimeOptionValueControlsHtml(timeFormat: TimeDisplayFormat, storedValue = ''): string {
  const { clock, period } = resolveClockAndPeriod(storedValue, timeFormat);
  const placeholder = timeInputPlaceholder(timeFormat);
  const periodHidden = timeFormat === '24' ? ' hidden' : '';

  return (
    `<input type="text" class="js-option-time-clock zippio-form-field__option-input--time" placeholder="${escapeHtml(placeholder)}" value="${escapeHtml(clock)}" />` +
    `<select class="js-option-time-period zippio-form-field__option-input--period"${periodHidden}>` +
    `<option value="AM"${period === 'AM' ? ' selected' : ''}>AM</option>` +
    `<option value="PM"${period === 'PM' ? ' selected' : ''}>PM</option>` +
    '</select>'
  );
}