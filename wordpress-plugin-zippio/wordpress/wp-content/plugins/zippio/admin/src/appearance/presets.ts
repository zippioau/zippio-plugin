import { applyBrandToPreset, normalizeBrandHex } from './brand';
import type {
  AppearanceSettingsBase,
  AppearanceTheme,
  FormAppearanceSettings,
  PresetAppearanceSettings,
  PresetAppearanceTheme,
} from './types';
import { DEFAULT_APPEARANCE_CALENDAR, DEFAULT_APPEARANCE_THEME, DEFAULT_BRAND_COLOR } from './types';

function baseTokens(): AppearanceSettingsBase {
  return {
    general: {
      maxWidth: 'inherit',
      padding: { top: '0', right: '0', bottom: '0', left: '0' },
      margin: { top: '0', right: 'auto', bottom: '0', left: 'auto' },
      alignment: 'left',
      buttonGap: '32px',
      messageGap: '32px',
    },
    styles: {
      backgroundColor: '#FFFFFF',
      textColor: '#333333',
      fontFamily: 'inherit',
      fontSize: '16px',
      borderRadius: '4px',
      fieldGap: '20px',
      boxShadow: 'none',
      frameBorderColor: '#E2E2E2',
      frameBorderWidth: '1px',
      frameBorderTop: false,
      frameBorderRight: false,
      frameBorderBottom: false,
      frameBorderLeft: false,
    },
    fields: {
      borderStyle: 'solid',
      borderColor: '#E2E2E2',
      borderWidth: '1px',
      borderTop: true,
      borderRight: true,
      borderBottom: true,
      borderLeft: true,
      backgroundColor: '#FFFFFF',
      placeholderColor: '#B2B2B2',
      boxShadow: 'none',
      hover: { borderColor: '#E2E2E2', textColor: '#333333', boxShadow: 'none' },
      active: { borderColor: '#333333', textColor: '#333333', boxShadow: 'none' },
      error: {
        borderColor: '#dc3545',
        textColor: '#dc3545',
        boxShadow: '0 0 0 2px color-mix(in srgb, #dc3545 30%, transparent)',
      },
      labelFontSize: 'inherit',
      labelLineHeight: 'inherit',
      labelFontWeight: '600',
      inputFontSize: '18px',
      inputLineHeight: 'inherit',
      inputFontWeight: 'inherit',
      inputWidth: '100%',
      inputMinWidth: 'auto',
      inputHeight: 'auto',
      inputMinHeight: '47px',
      inputPadding: { top: '6px', right: '16px', bottom: '6px', left: '16px' },
    },
    buttons: {
      normal: {
        backgroundColor: '#000000',
        textColor: '#FFFFFF',
        borderColor: '#000000',
      },
      hover: {
        backgroundColor: '#FFA220',
        textColor: '#FFFFFF',
        borderColor: '#FFA220',
      },
      active: {
        backgroundColor: '#FFA220',
        textColor: '#FFFFFF',
        borderColor: '#FFA220',
      },
      borderRadius: '4px',
      borderWidth: '1px',
      borderTop: true,
      borderRight: true,
      borderBottom: true,
      borderLeft: true,
      textTransform: 'none',
      fontSize: 'inherit',
      lineHeight: 'inherit',
      fontWeight: '600',
      width: '100%',
      minWidth: 'auto',
      height: 'auto',
      minHeight: '47px',
      padding: { top: '0', right: '32px', bottom: '0', left: '32px' },
    },
    messages: {
      fontSize: 'inherit',
      lineHeight: 'inherit',
      fontWeight: 'inherit',
      success: {
        backgroundColor: '#4CAF50',
        textColor: '#FFFFFF',
        borderColor: '#4CAF50',
      },
      error: {
        backgroundColor: '#F44336',
        textColor: '#FFFFFF',
        borderColor: '#F44336',
      },
    },
    calendar: { ...DEFAULT_APPEARANCE_CALENDAR },
    customCss: '',
  };
}

function mergeTokens(base: AppearanceSettingsBase, overrides: Partial<AppearanceSettingsBase>): AppearanceSettingsBase {
  return {
    ...base,
    ...overrides,
    general: { ...base.general, ...overrides.general },
    styles: { ...base.styles, ...overrides.styles },
    fields: {
      ...base.fields,
      ...overrides.fields,
      hover: { ...base.fields.hover, ...overrides.fields?.hover },
      active: { ...base.fields.active, ...overrides.fields?.active },
      error: { ...base.fields.error, ...overrides.fields?.error },
    },
    buttons: {
      ...base.buttons,
      ...overrides.buttons,
      normal: { ...base.buttons.normal, ...overrides.buttons?.normal },
      hover: { ...base.buttons.hover, ...overrides.buttons?.hover },
      active: { ...base.buttons.active, ...overrides.buttons?.active },
    },
    messages: {
      ...base.messages,
      ...overrides.messages,
      success: { ...base.messages.success, ...overrides.messages?.success },
      error: { ...base.messages.error, ...overrides.messages?.error },
    },
    calendar: { ...base.calendar, ...overrides.calendar },
  };
}

const MINIMAL_BASE = baseTokens();
const MODERN_BASE = mergeTokens(baseTokens(), {
  styles: {
    fieldGap: '32px',
    boxShadow: '0 8px 24px rgba(0, 0, 0, 0.08)',
  },
  buttons: {
    borderRadius: '16px',
  },
});
const CLASSIC_BASE = mergeTokens(baseTokens(), {
  fields: {
    borderTop: false,
    borderRight: false,
    borderBottom: true,
    borderLeft: false,
    inputPadding: { top: '6px', right: '0', bottom: '6px', left: '0' },
  },
  buttons: {
    borderRadius: '0',
    textTransform: 'uppercase',
  },
});

export const APPEARANCE_PRESETS: Record<PresetAppearanceTheme, AppearanceSettingsBase> = {
  minimal: MINIMAL_BASE,
  modern: MODERN_BASE,
  classic: CLASSIC_BASE,
};

export const MINIMAL_PRESET = applyBrandToPreset(MINIMAL_BASE, DEFAULT_BRAND_COLOR);
export const MODERN_PRESET = applyBrandToPreset(MODERN_BASE, DEFAULT_BRAND_COLOR);
export const CLASSIC_PRESET = applyBrandToPreset(CLASSIC_BASE, DEFAULT_BRAND_COLOR);

export const APPEARANCE_THEME_LABELS: Record<AppearanceTheme, string> = {
  minimal: 'Minimal',
  modern: 'Modern',
  classic: 'Classic',
  custom: 'Custom',
};

export function getAppearanceThemeLabel(theme: string): string {
  if (theme in APPEARANCE_THEME_LABELS) {
    return APPEARANCE_THEME_LABELS[theme as AppearanceTheme];
  }

  return theme;
}

export function isPresetAppearanceTheme(value: string): value is PresetAppearanceTheme {
  return Object.prototype.hasOwnProperty.call(APPEARANCE_PRESETS, value);
}

export function applyBrandToAppearanceTokens(
  preset: AppearanceSettingsBase,
  brandHex: string,
): AppearanceSettingsBase {
  return applyBrandToPreset(preset, brandHex);
}

export function getPresetSettings(
  theme: PresetAppearanceTheme,
  brandColor: string = DEFAULT_BRAND_COLOR,
): PresetAppearanceSettings {
  const normalized = normalizeBrandHex(brandColor) ?? DEFAULT_BRAND_COLOR;
  const tokens = applyBrandToPreset(APPEARANCE_PRESETS[theme], normalized);

  return {
    theme,
    brandColor: normalized,
    ...tokens,
  };
}

export function applyPresetSettings(
  theme: PresetAppearanceTheme,
  brandColor: string = DEFAULT_BRAND_COLOR,
): PresetAppearanceSettings {
  return getPresetSettings(theme, brandColor);
}

export function resetAppearanceToDefault(
  baseline: FormAppearanceSettings = getPresetSettings(DEFAULT_APPEARANCE_THEME),
): FormAppearanceSettings {
  return JSON.parse(JSON.stringify(baseline)) as FormAppearanceSettings;
}