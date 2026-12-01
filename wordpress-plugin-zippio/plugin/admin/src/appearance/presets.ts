import type {
  AppearanceSettingsBase,
  AppearanceTheme,
  FormAppearanceSettings,
  PresetAppearanceSettings,
  PresetAppearanceTheme,
} from './types';
import { DEFAULT_APPEARANCE_THEME } from './types';

export const MINIMAL_PRESET: AppearanceSettingsBase = {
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

export const APPEARANCE_PRESETS: Record<PresetAppearanceTheme, AppearanceSettingsBase> = {
  minimal: MINIMAL_PRESET,
};

export const APPEARANCE_THEME_LABELS: Record<AppearanceTheme, string> = {
  minimal: 'Minimal',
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

export function getPresetSettings(theme: PresetAppearanceTheme): PresetAppearanceSettings {
  return {
    theme,
    ...APPEARANCE_PRESETS[theme],
  };
}

export function applyPresetSettings(theme: PresetAppearanceTheme): PresetAppearanceSettings {
  return getPresetSettings(theme);
}

export function resetAppearanceToDefault(
  baseline: FormAppearanceSettings = getPresetSettings(DEFAULT_APPEARANCE_THEME),
): FormAppearanceSettings {
  return JSON.parse(JSON.stringify(baseline)) as FormAppearanceSettings;
}
