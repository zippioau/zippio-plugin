import { afterEach, describe, expect, it } from 'vitest';
import {
  APPEARANCE_THEME_LABELS,
  FORM_APPEARANCE_DEFAULTS,
  applyControlChange,
  getAppearanceThemeLabel,
  getPresetSettings,
  initAppearanceTab,
  resetAppearanceToDefault,
  type FormAppearanceSettings,
} from '../appearance';
import { applyAppearanceGeneratedCss, applyAppearanceStyles } from '../appearance/apply-styles';
import { parseAppearanceInput, readAppearanceControls } from '../appearance/controls';
import { settingsToCssVars } from '../appearance/preview-styles';
import { renderBoxSpacingInputs } from './appearance-test-helpers';

function createAppearancePanelMarkup(settings: FormAppearanceSettings = FORM_APPEARANCE_DEFAULTS): string {
  const serialized = JSON.stringify(settings);

  return `
    <form class="zippio-form">
      <div id="zippio-appearance-panel" class="zippio-appearance">
        <div class="zippio-appearance__toolbar">
          <button type="button" class="js-appearance-reset">Reset</button>
        </div>

        <div class="zippio-tabs zippio-appearance__sub-tabs">
          <div class="zippio-tabs__nav">
            <div class="zippio-tabs__list">
              <button type="button" class="js-tab-button zippio-tabs__button zippio-tabs__button--active" data-tab="appearance-general">General</button>
            </div>
          </div>

          <div class="js-tab-content" data-tab="appearance-general">
            <input type="text" class="js-appearance-control" data-appearance-field="general.maxWidth" value="${settings.general.maxWidth}" />
            ${renderBoxSpacingInputs('general.padding', settings.general.padding)}
            <select class="js-appearance-control" data-appearance-field="general.alignment">
              <option value="left">Left</option>
              <option value="center">Center</option>
              <option value="right">Right</option>
            </select>
            ${renderBoxSpacingInputs('general.margin', settings.general.margin)}
            <input type="text" class="js-appearance-control" data-appearance-field="styles.backgroundColor" value="${settings.styles.backgroundColor}" />
            <input type="text" class="js-appearance-control" data-appearance-field="styles.fontFamily" value="${settings.styles.fontFamily}" />
            <input type="text" class="js-appearance-control" data-appearance-field="buttons.normal.backgroundColor" value="${settings.buttons.normal.backgroundColor}" />
            <input type="text" class="js-appearance-control" data-appearance-field="buttons.textTransform" value="${settings.buttons.textTransform}" />
            <textarea class="js-appearance-control" data-appearance-field="customCss">${settings.customCss}</textarea>
          </div>
        </div>

        <input type="hidden" name="appearance" id="zippio-appearance-input" value='${serialized}' />
      </div>
    </form>
  `;
}

function getHiddenInput(): HTMLInputElement {
  return document.querySelector<HTMLInputElement>('#zippio-appearance-input')!;
}

describe('appearance preset helpers', () => {
  it('exports theme labels for preset and custom themes', () => {
    expect(APPEARANCE_THEME_LABELS).toEqual({
      minimal: 'Minimal',
      modern: 'Modern',
      classic: 'Classic',
      custom: 'Custom',
    });
    expect(getAppearanceThemeLabel('custom')).toBe('Custom');
    expect(getAppearanceThemeLabel('unknown')).toBe('unknown');
  });

  it('returns complete preset settings for minimal', () => {
    const preset = getPresetSettings('minimal');

    expect(preset.theme).toBe('minimal');
    expect(preset).toMatchObject({
      general: FORM_APPEARANCE_DEFAULTS.general,
      styles: FORM_APPEARANCE_DEFAULTS.styles,
    });
  });

  it('resetAppearanceToDefault clones the provided baseline', () => {
    const baseline: FormAppearanceSettings = {
      ...FORM_APPEARANCE_DEFAULTS,
      general: {
        ...FORM_APPEARANCE_DEFAULTS.general,
        maxWidth: '500px',
      },
    };

    expect(resetAppearanceToDefault(baseline)).toEqual(baseline);
    expect(resetAppearanceToDefault(baseline)).not.toBe(baseline);
  });
});

describe('preset preview styles', () => {
  it('maps minimal settings to CSS variables', () => {
    const vars = settingsToCssVars(getPresetSettings('minimal'));

    expect(vars['--zippio-container-background']).toBe('#FFFFFF');
    expect(vars['--zippio-button-bg']).toBe('#000000');
  });

  it('applies generated CSS for stored settings', () => {
    const host = document.createElement('div');
    const minimalContainer = document.createElement('div');
    host.appendChild(minimalContainer);

    applyAppearanceStyles(minimalContainer, getPresetSettings('minimal'));
    applyAppearanceGeneratedCss(host, getPresetSettings('minimal'));

    const generatedCss = host.querySelector<HTMLStyleElement>('#zippio-appearance-generated-css')?.textContent;
    expect(generatedCss).toContain('--zippio-button-bg: #000000;');
    expect(generatedCss).toContain('--zippio-button-text-transform: none;');
    expect(minimalContainer.getAttribute('style')).toBeNull();
  });
});

describe('applyControlChange', () => {
  it('switches to Custom when a preset token actually changes', () => {
    const base = getPresetSettings('minimal');
    const updated = applyControlChange(base, 'fields.borderColor', '#111111');

    expect(updated.theme).toBe('custom');
    expect(updated.fields.borderColor).toBe('#111111');
  });

  it('leaves the preset when the submitted value matches the stored document', () => {
    const base = getPresetSettings('modern', '#E07A2F');
    const unchanged = applyControlChange(base, 'styles.borderRadius', base.styles.borderRadius);

    expect(unchanged.theme).toBe('modern');
  });
});

describe('initAppearanceTab reset interactions', () => {
  afterEach(() => {
    delete (globalThis as typeof globalThis & { zippioAppearance?: unknown }).zippioAppearance;
  });

  it('restores global defaults when reset is clicked', () => {
    const globalDefaults: FormAppearanceSettings = {
      ...FORM_APPEARANCE_DEFAULTS,
      general: {
        ...FORM_APPEARANCE_DEFAULTS.general,
        maxWidth: '720px',
      },
    };
    (globalThis as typeof globalThis & { zippioAppearance?: unknown }).zippioAppearance = {
      defaults: FORM_APPEARANCE_DEFAULTS,
      globalDefaults,
      appearance: FORM_APPEARANCE_DEFAULTS,
    };

    document.body.innerHTML = createAppearancePanelMarkup();
    initAppearanceTab();

    const maxWidthInput = document.querySelector<HTMLInputElement>(
      '[data-appearance-field="general.maxWidth"]',
    )!;
    maxWidthInput.value = '1200px';
    maxWidthInput.dispatchEvent(new Event('input', { bubbles: true }));

    document.querySelector<HTMLButtonElement>('.js-appearance-reset')?.click();

    const parsed = parseAppearanceInput(getHiddenInput())!;
    const panel = document.querySelector('#zippio-appearance-panel')!;
    const readBack = readAppearanceControls(panel, FORM_APPEARANCE_DEFAULTS);

    expect(parsed.general.maxWidth).toBe('720px');
    expect(readBack.general.maxWidth).toBe('720px');
    expect(maxWidthInput.value).toBe('720px');
  });

  it('serializes reset values before form submit', () => {
    document.body.innerHTML = createAppearancePanelMarkup();
    initAppearanceTab();

    const maxWidthInput = document.querySelector<HTMLInputElement>(
      '[data-appearance-field="general.maxWidth"]',
    )!;
    maxWidthInput.value = '1200px';
    maxWidthInput.dispatchEvent(new Event('input', { bubbles: true }));

    const customValue = getHiddenInput().value;

    document.querySelector<HTMLButtonElement>('.js-appearance-reset')?.click();

    expect(getHiddenInput().value).not.toBe(customValue);

    document.querySelector('form')?.dispatchEvent(new Event('submit', { bubbles: true }));

    expect(parseAppearanceInput(getHiddenInput())?.general.maxWidth).toBe(
      FORM_APPEARANCE_DEFAULTS.general.maxWidth,
    );
  });
});
