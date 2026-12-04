import { applyBrandToPreset, normalizeBrandHex } from './brand';
import type {
  AppearanceSettingsBase,
  AppearanceTheme,
  FormAppearanceSettings,
  PresetAppearanceSettings,
  PresetAppearanceTheme,
} from './types';
import { DEFAULT_APPEARANCE_THEME, DEFAULT_BRAND_COLOR } from './types';

function baseTokens(): AppearanceSettingsBase {
  return {
    general: {
      maxWidth: '800px',
      padding: { top: '32px', right: '32px', bottom: '32px', left: '32px' },
      margin: { top: '0', right: 'auto', bottom: '0', left: '0' },
      alignment: 'left',
    },
    styles: {
      backgroundColor: '#FFFFFF',
      textColor: '#333333',
      fontFamily:
        '-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,Helvetica Neue,Arial,Noto Sans,sans-serif',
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
      focusColor: '#333333',
      focusRingColor: 'rgba(0, 0, 0, 0.1)',
      errorColor: '#dc3545',
      labelFontWeight: '600',
      inputFontSize: '18px',
      inputMinHeight: '47px',
      inputPadding: { top: '6px', right: '16px', bottom: '6px', left: '16px' },
    },
    buttons: {
      normal: {
        backgroundColor: '#000000',
        textColor: '#FFFFFF',
        borderColor: '#000000',
        borderRadius: '4px',
      },
      hover: {
        backgroundColor: '#FFA220',
        textColor: '#FFFFFF',
        borderColor: '#FFA220',
        borderRadius: '4px',
      },
      active: {
        backgroundColor: '#FFA220',
        textColor: '#FFFFFF',
        borderColor: '#FFA220',
        borderRadius: '4px',
      },
      borderWidth: '1px',
      borderTop: true,
      borderRight: true,
      borderBottom: true,
      borderLeft: true,
      textTransform: 'none',
      fontWeight: '600',
      minHeight: '47px',
      padding: { top: '0', right: '32px', bottom: '0', left: '32px' },
    },
    messages: {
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
    customCss: '',
  };
}

function mergeTokens(base: AppearanceSettingsBase, overrides: Partial<AppearanceSettingsBase>): AppearanceSettingsBase {
  return {
    ...base,
    ...overrides,
    general: { ...base.general, ...overrides.general },
    styles: { ...base.styles, ...overrides.styles },
    fields: { ...base.fields, ...overrides.fields },
    buttons: {
      ...base.buttons,
      ...overrides.buttons,
      normal: { ...base.buttons.normal, ...overrides.buttons?.normal },
      hover: { ...base.buttons.hover, ...overrides.buttons?.hover },
      active: { ...base.buttons.active, ...overrides.buttons?.active },
    },
    messages: {
      success: { ...base.messages.success, ...overrides.messages?.success },
      error: { ...base.messages.error, ...overrides.messages?.error },
    },
  };
}

const MINIMAL_BASE = baseTokens();
const MODERN_BASE = mergeTokens(baseTokens(), {
  styles: {
    borderRadius: '16px',
    fieldGap: '32px',
    boxShadow: '0 8px 24px rgba(0, 0, 0, 0.08)',
  },
  buttons: {
    normal: { borderRadius: '16px' },
    hover: { borderRadius: '16px' },
    active: { borderRadius: '16px' },
  },
});
const CLASSIC_BASE = mergeTokens(baseTokens(), {
  styles: {
    borderRadius: '0',
    fieldGap: '20px',
    boxShadow: 'none',
    frameBorderTop: true,
    frameBorderRight: true,
    frameBorderBottom: true,
    frameBorderLeft: true,
    frameBorderWidth: '2px',
  },
  buttons: {
    normal: { borderRadius: '0' },
    hover: { borderRadius: '0' },
    active: { borderRadius: '0' },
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