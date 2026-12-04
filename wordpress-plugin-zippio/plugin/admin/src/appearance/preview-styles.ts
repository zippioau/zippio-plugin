import { boxSpacingToCss, marginToCssVars } from './box-spacing';
import { previewContainerFontFamily } from './theme-font';
import type {
  AppearanceButtons,
  AppearanceFields,
  AppearanceStyles,
  AppearanceTheme,
  FormAppearanceSettings,
} from './types';

export const PREVIEW_FORM_SELECTOR = '.cc-container[data-form-id="preview"]';

export function getThemeClassName(theme: AppearanceTheme): string {
  switch (theme) {
    case 'custom':
      return 'cc-theme-custom';
    case 'minimal':
    default:
      return 'cc-theme-minimal';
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
    '--cc-container-border-top': side(styles.frameBorderTop),
    '--cc-container-border-right': side(styles.frameBorderRight),
    '--cc-container-border-bottom': side(styles.frameBorderBottom),
    '--cc-container-border-left': side(styles.frameBorderLeft),
  };
}

function getFieldBorderVars(fields: AppearanceFields): Record<string, string> {
  const side = (enabled: boolean): string =>
    getSideBorderValue(enabled, fields.borderWidth, fields.borderStyle, fields.borderColor);

  return {
    '--cc-fields-border-top': side(fields.borderTop),
    '--cc-fields-border-right': side(fields.borderRight),
    '--cc-fields-border-bottom': side(fields.borderBottom),
    '--cc-fields-border-left': side(fields.borderLeft),
  };
}

function getButtonBorderVars(buttons: AppearanceButtons): Record<string, string> {
  const side = (enabled: boolean, color: string): string =>
    getSideBorderValue(enabled, buttons.borderWidth, 'solid', color);

  return {
    '--cc-button-border-top': side(buttons.borderTop, buttons.normal.borderColor),
    '--cc-button-border-right': side(buttons.borderRight, buttons.normal.borderColor),
    '--cc-button-border-bottom': side(buttons.borderBottom, buttons.normal.borderColor),
    '--cc-button-border-left': side(buttons.borderLeft, buttons.normal.borderColor),
    '--cc-button-hover-border-top': side(buttons.borderTop, buttons.hover.borderColor),
    '--cc-button-hover-border-right': side(buttons.borderRight, buttons.hover.borderColor),
    '--cc-button-hover-border-bottom': side(buttons.borderBottom, buttons.hover.borderColor),
    '--cc-button-hover-border-left': side(buttons.borderLeft, buttons.hover.borderColor),
    '--cc-button-active-border-top': side(buttons.borderTop, buttons.active.borderColor),
    '--cc-button-active-border-right': side(buttons.borderRight, buttons.active.borderColor),
    '--cc-button-active-border-bottom': side(buttons.borderBottom, buttons.active.borderColor),
    '--cc-button-active-border-left': side(buttons.borderLeft, buttons.active.borderColor),
  };
}

export function settingsToCssVars(
  settings: FormAppearanceSettings,
  themeFontFamily = '',
): Record<string, string> {
  const { general, styles, fields, buttons, messages } = settings;
  const containerFontFamily = previewContainerFontFamily(settings, themeFontFamily);

  const vars: Record<string, string> = {
    ...marginToCssVars(general.margin, general.alignment),
    ...getFrameBorderVars(styles),
    ...getFieldBorderVars(fields),
    ...getButtonBorderVars(buttons),
    '--cc-container-max-width': general.maxWidth,
    '--cc-container-padding': boxSpacingToCss(general.padding),
    '--cc-container-background': styles.backgroundColor,
    '--cc-container-color': styles.textColor,
    '--cc-container-font-size': styles.fontSize,
    '--cc-container-border-radius': styles.borderRadius,
    '--cc-input-border-radius': buttons.normal.borderRadius,
    '--cc-message-border-radius': buttons.normal.borderRadius,
    '--cc-fields-gap': styles.fieldGap,
    '--cc-container-box-shadow': styles.boxShadow,
    '--cc-fields-border-style': fields.borderStyle,
    '--cc-fields-border-color': fields.borderColor,
    '--cc-fields-border-width': fields.borderWidth,
    '--cc-fields-background': fields.backgroundColor,
    '--cc-fields-placeholder-color': fields.placeholderColor,
    '--cc-fields-focus-color': fields.focusColor,
    '--cc-fields-focus-ring': fields.focusRingColor,
    '--cc-fields-error-color': fields.errorColor,
    '--cc-fields-label-font-weight': fields.labelFontWeight,
    '--cc-input-font-size': fields.inputFontSize,
    '--cc-input-min-height': fields.inputMinHeight,
    '--cc-input-padding': boxSpacingToCss(fields.inputPadding),
    '--cc-button-bg': buttons.normal.backgroundColor,
    '--cc-button-color': buttons.normal.textColor,
    '--cc-button-border-color': buttons.normal.borderColor,
    '--cc-button-border-radius': buttons.normal.borderRadius,
    '--cc-button-hover-bg': buttons.hover.backgroundColor,
    '--cc-button-hover-color': buttons.hover.textColor,
    '--cc-button-hover-border-color': buttons.hover.borderColor,
    '--cc-button-active-bg': buttons.active.backgroundColor,
    '--cc-button-active-color': buttons.active.textColor,
    '--cc-button-active-border-color': buttons.active.borderColor,
    '--cc-button-text-transform': buttons.textTransform,
    '--cc-button-font-weight': buttons.fontWeight,
    '--cc-button-min-height': buttons.minHeight,
    '--cc-button-padding': boxSpacingToCss(buttons.padding),
    '--cc-message-success-bg': messages.success.backgroundColor,
    '--cc-message-success-color': messages.success.textColor,
    '--cc-message-success-border': messages.success.borderColor,
    '--cc-message-error-bg': messages.error.backgroundColor,
    '--cc-message-error-color': messages.error.textColor,
    '--cc-message-error-border': messages.error.borderColor,
  };

  if (containerFontFamily !== undefined) {
    vars['--cc-container-font-family'] = containerFontFamily;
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
