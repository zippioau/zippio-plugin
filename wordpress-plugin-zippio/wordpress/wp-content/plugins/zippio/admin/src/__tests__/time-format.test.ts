import { describe, expect, it } from 'vitest';
import {
  formatTimeFrom24Hour,
  maskTimeInputValue,
  parseTimeTo24Hour,
  timeInputPlaceholder,
} from '../../../common/time-format';

describe('time-format', () => {
  it('formats canonical values for 12-hour display', () => {
    expect(formatTimeFrom24Hour('00:00', '12')).toBe('12:00 AM');
    expect(formatTimeFrom24Hour('12:00', '12')).toBe('12:00 PM');
    expect(formatTimeFrom24Hour('13:30', '12')).toBe('1:30 PM');
  });

  it('parses 12-hour and 24-hour input to HH:MM', () => {
    expect(parseTimeTo24Hour('12:00 PM')).toBe('12:00');
    expect(parseTimeTo24Hour('1:05 am')).toBe('01:05');
    expect(parseTimeTo24Hour('23:15', '24')).toBe('23:15');
    expect(parseTimeTo24Hour('9:30')).toBe('09:30');
  });

  it('returns placeholders per format', () => {
    expect(timeInputPlaceholder('12')).toBe('hh:mm');
    expect(timeInputPlaceholder('24')).toBe('HH:MM');
  });

  it('masks 12-hour clock input with auto-colon', () => {
    expect(maskTimeInputValue('apm', '12')).toBe('');
    expect(maskTimeInputValue('a12', '12')).toBe('1:2');
    expect(maskTimeInputValue('100', '12')).toBe('1:00');
    expect(maskTimeInputValue('0100', '12')).toBe('1:00');
    expect(maskTimeInputValue('10', '12')).toBe('1:0');
    expect(maskTimeInputValue('1230', '12')).toBe('12:30');
    expect(maskTimeInputValue('1030', '12')).toBe('10:30');
    expect(maskTimeInputValue('930', '12')).toBe('9:30');
    expect(maskTimeInputValue('9', '12')).toBe('9');
    expect(maskTimeInputValue('93', '12')).toBe('9:3');
  });

  it('masks 24-hour input with auto-colon', () => {
    expect(maskTimeInputValue('0930', '24')).toBe('09:30');
    expect(maskTimeInputValue('9', '24')).toBe('9');
  });
});