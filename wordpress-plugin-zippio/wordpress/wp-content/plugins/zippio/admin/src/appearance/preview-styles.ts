import { boxSpacingToCss, marginToCssVars } from './box-spacing';
import {
  resolveCalendarSelectedDayBackground,
  resolveCalendarSelectedDayColor,
} from './calendar-colors';
import { previewContainerFontFamily } from './theme-font';
import type {
  AppearanceButtons,
  AppearanceFields,
  AppearanceStyles,
  AppearanceTheme,
  FormAppearanceSettings,
} from './types';

export const PREVIEW_FORM_SELECTOR = '.zippio-container[data-form-id="preview"]';

export function getThemeClassName(theme: AppearanceTheme): string {
  switch (theme) {
    case 'custom':
      return 'zippio-theme-custom';
    case 'minimal':
    default:
      return 'zippio-theme-minimal';
  }
}

function getSideBorderValue(
  enabled: boolean,
  width: string,
  style: string,
  color: string,
): string {
  return enabled ? `${width} ${style} ${color}` : '0';
}

function getFrameBorderVars(styles: AppearanceStyles): Record<string, string> {
  const width = styles.frameBorderWidth;
  const color = styles.frameBorderColor;
  const side = (enabled: boolean): string => (enabled ? `${width} solid ${color}` : '0');

  return {
    '--zippio-container-border-top': side(styles.frameBorderTop),
    '--zippio-container-border-right': side(styles.frameBorderRight),
    '--zippio-container-border-bottom': side(styles.frameBorderBottom),
    '--zippio-container-border-left': side(styles.frameBorderLeft),
  };
}

function getFieldBorderVars(fields: AppearanceFields): Record<string, string> {
  const side = (enabled: boolean): string =>
    getSideBorderValue(enabled, fields.borderWidth, fields.borderStyle, fields.borderColor);

  return {
    '--zippio-fields-border-top': side(fields.borderTop),
    '--zippio-fields-border-right': side(fields.borderRight),
    '--zippio-fields-border-bottom': side(fields.borderBottom),
    '--zippio-fields-border-left': side(fields.borderLeft),
  };
}

function getButtonBorderVars(buttons: AppearanceButtons): Record<string, string> {
  const side = (enabled: boolean, color: string): string =>
    getSideBorderValue(enabled, buttons.borderWidth, 'solid', color);

  return {
    '--zippio-button-border-top': side(buttons.borderTop, buttons.normal.borderColor),
    '--zippio-button-border-right': side(buttons.borderRight, buttons.normal.borderColor),
    '--zippio-button-border-bottom': side(buttons.borderBottom, buttons.normal.borderColor),
    '--zippio-button-border-left': side(buttons.borderLeft, buttons.normal.borderColor),
    '--zippio-button-hover-border-top': side(buttons.borderTop, buttons.hover.borderColor),
    '--zippio-button-hover-border-right': side(buttons.borderRight, buttons.hover.borderColor),
    '--zippio-button-hover-border-bottom': side(buttons.borderBottom, buttons.hover.borderColor),
    '--zippio-button-hover-border-left': side(buttons.borderLeft, buttons.hover.borderColor),
    '--zippio-button-active-border-top': side(buttons.borderTop, buttons.active.borderColor),
    '--zippio-button-active-border-right': side(buttons.borderRight, buttons.active.borderColor),
    '--zippio-button-active-border-bottom': side(buttons.borderBottom, buttons.active.borderColor),
    '--zippio-button-active-border-left': side(buttons.borderLeft, buttons.active.borderColor),
  };
}

export function settingsToCssVars(
  settings: FormAppearanceSettings,
  themeFontFamily = '',
): Record<string, string> {
  const { general, styles, fields, buttons, messages, calendar } = settings;
  const containerFontFamily = previewContainerFontFamily(settings, themeFontFamily);

  const vars: Record<string, string> = {
    ...marginToCssVars(general.margin, general.alignment),
    ...getFrameBorderVars(styles),
    ...getFieldBorderVars(fields),
    ...getButtonBorderVars(buttons),
    '--zippio-container-max-width': general.maxWidth,
    '--zippio-container-padding': boxSpacingToCss(general.padding),
    '--zippio-fields-button-gap': general.buttonGap,
    '--zippio-button-message-gap': general.messageGap,
    '--zippio-container-background': styles.backgroundColor,
    '--zippio-container-color': styles.textColor,
    '--zippio-container-font-size': styles.fontSize,
    '--zippio-container-border-radius': styles.borderRadius,
    '--zippio-input-border-radius': buttons.borderRadius,
    '--zippio-message-border-radius': buttons.borderRadius,
    '--zippio-fields-gap': styles.fieldGap,
    '--zippio-container-box-shadow': styles.boxShadow,
    '--zippio-fields-border-style': fields.borderStyle,
    '--zippio-fields-border-color': fields.borderColor,
    '--zippio-fields-border-width': fields.borderWidth,
    '--zippio-fields-background': fields.backgroundColor,
    '--zippio-fields-placeholder-color': fields.placeholderColor,
    '--zippio-input-box-shadow': fields.boxShadow,
    '--zippio-input-hover-border-color': fields.hover.borderColor,
    '--zippio-input-hover-color': fields.hover.textColor,
    '--zippio-input-hover-box-shadow': fields.hover.boxShadow,
    '--zippio-input-active-border-color': fields.active.borderColor,
    '--zippio-input-active-color': fields.active.textColor,
    '--zippio-input-active-box-shadow': fields.active.boxShadow,
    '--zippio-input-error-border-color': fields.error.borderColor,
    '--zippio-input-error-color': fields.error.textColor,
    '--zippio-input-error-box-shadow': fields.error.boxShadow,
    '--zippio-fields-label-font-size': fields.labelFontSize,
    '--zippio-fields-label-line-height': fields.labelLineHeight,
    '--zippio-fields-label-font-weight': fields.labelFontWeight,
    '--zippio-input-font-size': fields.inputFontSize,
    '--zippio-input-line-height': fields.inputLineHeight,
    '--zippio-input-font-weight': fields.inputFontWeight,
    '--zippio-input-width': fields.inputWidth,
    '--zippio-input-min-width': fields.inputMinWidth,
    '--zippio-input-height': fields.inputHeight,
    '--zippio-input-min-height': fields.inputMinHeight,
    '--zippio-input-padding': boxSpacingToCss(fields.inputPadding),
    '--zippio-button-bg': buttons.normal.backgroundColor,
    '--zippio-button-color': buttons.normal.textColor,
    '--zippio-button-border-color': buttons.normal.borderColor,
    '--zippio-button-border-radius': buttons.borderRadius,
    '--zippio-button-hover-bg': buttons.hover.backgroundColor,
    '--zippio-button-hover-color': buttons.hover.textColor,
    '--zippio-button-hover-border-color': buttons.hover.borderColor,
    '--zippio-button-active-bg': buttons.active.backgroundColor,
    '--zippio-button-active-color': buttons.active.textColor,
    '--zippio-button-active-border-color': buttons.active.borderColor,
    '--zippio-button-text-transform': buttons.textTransform,
    '--zippio-button-font-size': buttons.fontSize,
    '--zippio-button-line-height': buttons.lineHeight,
    '--zippio-button-font-weight': buttons.fontWeight,
    '--zippio-button-width': buttons.width,
    '--zippio-button-min-width': buttons.minWidth,
    '--zippio-button-height': buttons.height,
    '--zippio-button-min-height': buttons.minHeight,
    '--zippio-button-padding': boxSpacingToCss(buttons.padding),
    '--zippio-message-font-size': messages.fontSize,
    '--zippio-message-line-height': messages.lineHeight,
    '--zippio-message-font-weight': messages.fontWeight,
    '--zippio-message-success-bg': messages.success.backgroundColor,
    '--zippio-message-success-color': messages.success.textColor,
    '--zippio-message-success-border': messages.success.borderColor,
    '--zippio-message-error-bg': messages.error.backgroundColor,
    '--zippio-message-error-color': messages.error.textColor,
    '--zippio-message-error-border': messages.error.borderColor,
    '--zippio-calendar-background': calendar.backgroundColor,
    '--zippio-calendar-day-selected-background': resolveCalendarSelectedDayBackground(settings),
    '--zippio-calendar-day-selected-color': resolveCalendarSelectedDayColor(settings),
    '--zippio-calendar-day-today-background': calendar.todayBackground,
    '--zippio-calendar-day-today-color': calendar.todayColor,
    '--zippio-calendar-day-hover-background': calendar.dayHoverBackground,
    '--zippio-calendar-day-hover-color': calendar.dayHoverColor,
  };

  if (containerFontFamily !== undefined) {
    vars['--zippio-container-font-family'] = containerFontFamily;
  }

  return vars;
}

export function generateCss(
  settings: FormAppearanceSettings,
  selector: string = PREVIEW_FORM_SELECTOR,
  themeFontFamily = '',
): string {
  const themeClass = getThemeClassName(settings.theme);
  const vars = settingsToCssVars(settings, themeFontFamily);
  const declarations = Object.entries(vars)
    .map(([name, value]) => `  ${name}: ${value};`)
    .join('\n');

  return `/* Theme: ${settings.theme} (${themeClass}) */\n${selector} {\n${declarations}\n}\n`;
}
