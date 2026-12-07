import { normalizeBrandHex, readableText } from './brand';
import { cloneAppearanceSettings } from './controls';
import type { AppearanceCalendar, FormAppearanceSettings } from './types';
import { DEFAULT_APPEARANCE_CALENDAR, isPresetAppearanceSettings } from './types';

function migrateLegacyCalendar(calendar: Partial<AppearanceCalendar> | undefined): AppearanceCalendar {
  const input = calendar ?? {};
  const hasSelectedBackground = Object.prototype.hasOwnProperty.call(input, 'selectedDayBackground');
  const hasTodayBackground = Object.prototype.hasOwnProperty.call(input, 'todayBackground');
  const hasHoverBackground = Object.prototype.hasOwnProperty.call(input, 'dayHoverBackground');

  return {
    ...DEFAULT_APPEARANCE_CALENDAR,
    ...input,
    backgroundColor: input.backgroundColor ?? DEFAULT_APPEARANCE_CALENDAR.backgroundColor,
    selectedDayBackground: hasSelectedBackground
      ? (input.selectedDayBackground ?? DEFAULT_APPEARANCE_CALENDAR.selectedDayBackground)
      : (input.selectedDayColor ?? DEFAULT_APPEARANCE_CALENDAR.selectedDayBackground),
    selectedDayColor: hasSelectedBackground
      ? (input.selectedDayColor ?? DEFAULT_APPEARANCE_CALENDAR.selectedDayColor)
      : '#FFFFFF',
    todayBackground: hasTodayBackground
      ? (input.todayBackground ?? DEFAULT_APPEARANCE_CALENDAR.todayBackground)
      : (input.todayColor ?? DEFAULT_APPEARANCE_CALENDAR.todayBackground),
    todayColor: hasTodayBackground
      ? (input.todayColor ?? DEFAULT_APPEARANCE_CALENDAR.todayColor)
      : '#FFFFFF',
    dayHoverBackground: hasHoverBackground
      ? (input.dayHoverBackground ?? DEFAULT_APPEARANCE_CALENDAR.dayHoverBackground)
      : (input.dayHoverColor ?? DEFAULT_APPEARANCE_CALENDAR.dayHoverBackground),
    dayHoverColor: hasHoverBackground
      ? (input.dayHoverColor ?? DEFAULT_APPEARANCE_CALENDAR.dayHoverColor)
      : '#000000',
  };
}

export function resolveCalendarSelectedDayBackground(settings: FormAppearanceSettings): string {
  const fallback =
    settings.calendar?.selectedDayBackground ?? DEFAULT_APPEARANCE_CALENDAR.selectedDayBackground;

  if (isPresetAppearanceSettings(settings)) {
    const brand = normalizeBrandHex(settings.brandColor ?? '');
    if (brand !== null) {
      return brand;
    }
  }

  return fallback;
}

export function resolveCalendarSelectedDayColor(settings: FormAppearanceSettings): string {
  const fallback =
    settings.calendar?.selectedDayColor ?? DEFAULT_APPEARANCE_CALENDAR.selectedDayColor;

  if (isPresetAppearanceSettings(settings)) {
    const brand = normalizeBrandHex(settings.brandColor ?? '');
    if (brand !== null) {
      return readableText(brand);
    }
  }

  return fallback;
}

export function mergeAppearanceSettings(settings: FormAppearanceSettings): FormAppearanceSettings {
  const merged = cloneAppearanceSettings(settings);
  merged.calendar = migrateLegacyCalendar(merged.calendar);

  if (isPresetAppearanceSettings(merged)) {
    const brand = normalizeBrandHex(merged.brandColor ?? '');
    if (brand !== null) {
      merged.calendar.selectedDayBackground = brand;
      merged.calendar.selectedDayColor = readableText(brand);
    }
  }

  return merged;
}