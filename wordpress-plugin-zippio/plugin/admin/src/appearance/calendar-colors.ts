import { normalizeBrandHex } from './brand';
import { cloneAppearanceSettings } from './controls';
import type { FormAppearanceSettings } from './types';
import { DEFAULT_APPEARANCE_CALENDAR, isPresetAppearanceSettings } from './types';

export function resolveCalendarSelectedDayColor(settings: FormAppearanceSettings): string {
  const fallback =
    settings.calendar?.selectedDayColor ?? DEFAULT_APPEARANCE_CALENDAR.selectedDayColor;

  if (isPresetAppearanceSettings(settings)) {
    const brand = normalizeBrandHex(settings.brandColor ?? '');
    if (brand !== null) {
      return brand;
    }
  }

  return fallback;
}

export function mergeAppearanceSettings(settings: FormAppearanceSettings): FormAppearanceSettings {
  const merged = cloneAppearanceSettings(settings);
  merged.calendar = {
    ...DEFAULT_APPEARANCE_CALENDAR,
    ...(merged.calendar ?? {}),
  };

  if (isPresetAppearanceSettings(merged)) {
    const brand = normalizeBrandHex(merged.brandColor ?? '');
    if (brand !== null) {
      merged.calendar.selectedDayColor = brand;
    }
  }

  return merged;
}