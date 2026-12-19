import { describe, expect, it } from 'vitest';
import {
  mergeAppearanceSettings,
  resolveCalendarSelectedDayBackground,
  resolveCalendarSelectedDayColor,
} from '../appearance/calendar-colors';
import { getPresetSettings } from '../appearance/presets';
import { settingsToCssVars } from '../appearance/preview-styles';

describe('resolveCalendarSelectedDayBackground', () => {
  it('uses brand color for preset themes even when stored calendar background differs', () => {
    const settings = {
      ...getPresetSettings('minimal', '#E07A2F'),
      calendar: {
        ...getPresetSettings('minimal').calendar,
        selectedDayBackground: '#123456',
      },
    };

    expect(resolveCalendarSelectedDayBackground(settings)).toBe('#E07A2F');
    expect(settingsToCssVars(settings)['--zippio-calendar-day-selected-background']).toBe('#E07A2F');
  });
});

describe('resolveCalendarSelectedDayColor', () => {
  it('uses readable brand text for preset themes even when stored calendar color differs', () => {
    const settings = {
      ...getPresetSettings('minimal', '#E07A2F'),
      calendar: {
        ...getPresetSettings('minimal').calendar,
        selectedDayColor: '#123456',
      },
    };

    expect(resolveCalendarSelectedDayColor(settings)).toBe('#000000');
    expect(settingsToCssVars(settings)['--zippio-calendar-day-selected-color']).toBe('#000000');
  });

  it('keeps hand-edited color on custom theme', () => {
    const settings = {
      ...getPresetSettings('minimal'),
      theme: 'custom' as const,
      brandColor: '#E07A2F',
      calendar: {
        ...getPresetSettings('minimal').calendar,
        selectedDayColor: '#123456',
      },
    };

    expect(resolveCalendarSelectedDayColor(settings)).toBe('#123456');
  });
});

describe('mergeAppearanceSettings', () => {
  it('fills missing calendar and aligns selected day with brand on presets', () => {
    const merged = mergeAppearanceSettings({
      theme: 'modern',
      brandColor: '#0F6E6E',
      general: getPresetSettings('modern').general,
      styles: getPresetSettings('modern').styles,
      fields: getPresetSettings('modern').fields,
      buttons: getPresetSettings('modern').buttons,
      messages: getPresetSettings('modern').messages,
      customCss: '',
    });

    expect(merged.calendar.backgroundColor).toBe('#FFFFFF');
    expect(merged.calendar.selectedDayBackground).toBe('#0F6E6E');
    expect(merged.calendar.selectedDayColor).toBe('#FFFFFF');
    expect(resolveCalendarSelectedDayBackground(merged)).toBe('#0F6E6E');
    expect(resolveCalendarSelectedDayColor(merged)).toBe('#FFFFFF');
  });
});