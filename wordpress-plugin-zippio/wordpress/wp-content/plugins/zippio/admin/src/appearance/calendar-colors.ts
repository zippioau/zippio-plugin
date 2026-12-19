import { normalizeBrandHex, readableText } from './brand';
import { cloneAppearanceSettings } from './controls';
import type { AppearanceCalendar, FormAppearanceSettings } from './types';
import { DEFAULT_APPEARANCE_CALENDAR, isPresetAppearanceSettings } from './types';

function normalizeCalendar(calendar: Partial<AppearanceCalendar> | undefined): AppearanceCalendar {
  return {
    ...DEFAULT_APPEARANCE_CALENDAR,
    ...calendar,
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
  merged.calendar = normalizeCalendar(merged.calendar);

  if (isPresetAppearanceSettings(merged)) {
    const brand = normalizeBrandHex(merged.brandColor ?? '');
    if (brand !== null) {
      merged.calendar.selectedDayBackground = brand;
      merged.calendar.selectedDayColor = readableText(brand);
    }
  }

  return merged;
}