export const APPEARANCE_THEMES = ['minimal', 'modern', 'classic', 'custom'] as const;

export type PresetAppearanceTheme = 'minimal' | 'modern' | 'classic';

export type AppearanceTheme = PresetAppearanceTheme | 'custom';

export const DEFAULT_APPEARANCE_THEME: PresetAppearanceTheme = 'minimal';

export const DEFAULT_BRAND_COLOR = '#000000';

export const APPEARANCE_ALIGNMENTS = ['left', 'center', 'right'] as const;
export type AppearanceAlignment = (typeof APPEARANCE_ALIGNMENTS)[number];

export const APPEARANCE_BORDER_STYLES = ['none', 'solid', 'dashed', 'dotted'] as const;
export type AppearanceBorderStyle = (typeof APPEARANCE_BORDER_STYLES)[number];

export const APPEARANCE_TEXT_TRANSFORMS = ['none', 'uppercase', 'lowercase', 'capitalize'] as const;
export type AppearanceTextTransform = (typeof APPEARANCE_TEXT_TRANSFORMS)[number];

export interface BoxSpacing {
  top: string;
  right: string;
  bottom: string;
  left: string;
}

export interface AppearanceGeneral {
  maxWidth: string;
  padding: BoxSpacing;
  margin: BoxSpacing;
  alignment: AppearanceAlignment;
  buttonGap: string;
  messageGap: string;
}

export interface AppearanceStyles {
  backgroundColor: string;
  textColor: string;
  fontFamily: string;
  fontSize: string;
  borderRadius: string;
  fieldGap: string;
  boxShadow: string;
  frameBorderColor: string;
  frameBorderWidth: string;
  frameBorderTop: boolean;
  frameBorderRight: boolean;
  frameBorderBottom: boolean;
  frameBorderLeft: boolean;
}

export interface AppearanceFieldInputState {
  borderColor: string;
  textColor: string;
  boxShadow: string;
}

export interface AppearanceFields {
  borderStyle: AppearanceBorderStyle;
  borderColor: string;
  borderWidth: string;
  borderTop: boolean;
  borderRight: boolean;
  borderBottom: boolean;
  borderLeft: boolean;
  backgroundColor: string;
  placeholderColor: string;
  boxShadow: string;
  hover: AppearanceFieldInputState;
  active: AppearanceFieldInputState;
  error: AppearanceFieldInputState;
  labelFontSize: string;
  labelLineHeight: string;
  labelFontWeight: string;
  inputFontSize: string;
  inputLineHeight: string;
  inputFontWeight: string;
  inputWidth: string;
  inputMinWidth: string;
  inputHeight: string;
  inputMinHeight: string;
  inputPadding: BoxSpacing;
}

export interface AppearanceButtonState {
  backgroundColor: string;
  textColor: string;
  borderColor: string;
}

export interface AppearanceButtons {
  normal: AppearanceButtonState;
  hover: AppearanceButtonState;
  active: AppearanceButtonState;
  borderRadius: string;
  borderWidth: string;
  borderTop: boolean;
  borderRight: boolean;
  borderBottom: boolean;
  borderLeft: boolean;
  textTransform: AppearanceTextTransform;
  fontSize: string;
  lineHeight: string;
  fontWeight: string;
  width: string;
  minWidth: string;
  height: string;
  minHeight: string;
  padding: BoxSpacing;
}

export interface AppearanceMessageStyle {
  backgroundColor: string;
  textColor: string;
  borderColor: string;
}

export interface AppearanceMessages {
  fontSize: string;
  lineHeight: string;
  fontWeight: string;
  success: AppearanceMessageStyle;
  error: AppearanceMessageStyle;
}

export interface AppearanceCalendar {
  backgroundColor: string;
  selectedDayBackground: string;
  selectedDayColor: string;
  todayBackground: string;
  todayColor: string;
  dayHoverBackground: string;
  dayHoverColor: string;
}

export const DEFAULT_APPEARANCE_CALENDAR: AppearanceCalendar = {
  backgroundColor: '#FFFFFF',
  selectedDayBackground: '#000000',
  selectedDayColor: '#FFFFFF',
  todayBackground: '#959EA9',
  todayColor: '#FFFFFF',
  dayHoverBackground: '#E6E6E6',
  dayHoverColor: '#000000',
};

export interface AppearanceSettingsBase {
  general: AppearanceGeneral;
  styles: AppearanceStyles;
  fields: AppearanceFields;
  buttons: AppearanceButtons;
  messages: AppearanceMessages;
  calendar: AppearanceCalendar;
  customCss: string;
}

export type PresetAppearanceSettings = AppearanceSettingsBase & {
  theme: PresetAppearanceTheme;
  brandColor?: string;
};

export type CustomAppearanceSettings = AppearanceSettingsBase & {
  theme: 'custom';
  brandColor?: string;
};

export type FormAppearanceSettings = PresetAppearanceSettings | CustomAppearanceSettings;

export function isCustomAppearanceSettings(
  settings: FormAppearanceSettings,
): settings is CustomAppearanceSettings {
  return settings.theme === 'custom';
}

export function isPresetAppearanceSettings(
  settings: FormAppearanceSettings,
): settings is PresetAppearanceSettings {
  return settings.theme !== 'custom';
}