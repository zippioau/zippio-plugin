import type { FormAppearanceSettings } from './types';
import { generateCss, getThemeClassName } from './preview-styles';

export const APPEARANCE_GENERATED_CSS_STYLE_ID = 'zippio-appearance-generated-css';

export function applyAppearanceStyles(container: HTMLElement, settings: FormAppearanceSettings): void {
  const themeClass = getThemeClassName(settings.theme);
  container.className = `zippio-container ${themeClass}`;
  container.dataset.formId = 'preview';
  container.removeAttribute('style');
}

export function applyAppearanceGeneratedCss(
  host: ParentNode,
  settings: FormAppearanceSettings,
  themeFontFamily = '',
): void {
  const css = generateCss(settings, undefined, themeFontFamily);
  const existing = host.querySelector<HTMLStyleElement>(`#${APPEARANCE_GENERATED_CSS_STYLE_ID}`);

  if (css.trim() === '') {
    existing?.remove();
    return;
  }

  const styleEl = existing ?? document.createElement('style');
  if (!existing) {
    styleEl.id = APPEARANCE_GENERATED_CSS_STYLE_ID;
    host.appendChild(styleEl);
  }

  styleEl.textContent = css;
}
