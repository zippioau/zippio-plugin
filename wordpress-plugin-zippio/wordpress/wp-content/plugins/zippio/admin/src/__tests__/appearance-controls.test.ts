import { afterEach, beforeEach, describe, expect, it } from 'vitest';
import {
  BRAND_SWATCHES,
  FORM_APPEARANCE_DEFAULTS,
  initAppearanceTab,
  selectAppearanceLook,
  setAppearanceBrandColor,
} from '../appearance';
import type { FormAppearanceSettings } from '../appearance';
import { getPresetSettings } from '../appearance/presets';
import {
  applyControlChange,
  bindAppearanceControls,
  cloneAppearanceSettings,
  getValueAtPath,
  parseAppearanceInput,
  readAppearanceControls,
  serializeAppearanceInput,
  setValueAtPath,
  writeAppearanceControls,
} from '../appearance/controls';
import { marginForAlignment } from '../appearance/box-spacing';
import { renderBoxSpacingInputs } from './appearance-test-helpers';

type ThemePaletteEntry = { color: string; name: string; slug: string };

function renderLookBrandControls(
  settings: FormAppearanceSettings,
  themePalette: ThemePaletteEntry[] = [],
): string {
  const brandHex = settings.brandColor ?? '';
  const looks = ['minimal', 'modern', 'classic', 'custom'] as const;
  const lookButtons = looks
    .map(
      (look) =>
        `<button type="button" class="js-appearance-look" data-appearance-look="${look}" aria-pressed="${settings.theme === look ? 'true' : 'false'}">${look}</button>`,
    )
    .join('');
  const swatches = BRAND_SWATCHES.map(
    (hex) =>
      `<button type="button" class="js-appearance-brand-swatch" data-brand-hex="${hex}" aria-pressed="${brandHex.toUpperCase() === hex ? 'true' : 'false'}"></button>`,
  ).join('');

  const paletteMarkup =
    themePalette.length === 0
      ? '<p class="zippio-appearance__palette-empty">This theme has no color palette. The current color is unchanged.</p>'
      : `<div class="zippio-appearance__palette-chips">${themePalette
          .map(
            (entry) =>
              `<button type="button" class="js-appearance-palette-chip" data-brand-hex="${entry.color}"></button>`,
          )
          .join('')}</div>`;

  return `
    <div class="zippio-appearance__look-brand">
      <div class="zippio-appearance__look-choices">${lookButtons}</div>
      <input type="color" class="js-appearance-brand-picker" value="#000000" />
      <input type="text" class="js-appearance-brand-hex" value="${brandHex}" />
      <div class="zippio-appearance__brand-swatches">${swatches}</div>
      <div class="zippio-appearance__match-website">${paletteMarkup}</div>
    </div>
  `;
}

function createAppearancePanelMarkup(
  settings: FormAppearanceSettings = FORM_APPEARANCE_DEFAULTS,
  themePalette: ThemePaletteEntry[] = [],
): string {
  const serialized = JSON.stringify(settings);

  return `
    <form class="zippio-form">
      <div id="zippio-appearance-panel" class="zippio-appearance">
        <div class="zippio-appearance__toolbar">
          <button type="button" class="js-appearance-reset">Reset</button>
        </div>

        ${renderLookBrandControls(settings, themePalette)}

        <div class="zippio-tabs zippio-appearance__sub-tabs">
          <div class="zippio-tabs__nav">
            <div class="zippio-tabs__list">
              <button type="button" class="js-tab-button zippio-tabs__button zippio-tabs__button--active" data-tab="appearance-general">General</button>
              <button type="button" class="js-tab-button zippio-tabs__button" data-tab="appearance-buttons">Buttons</button>
            </div>
          </div>

          <div class="js-tab-content" data-tab="appearance-general">
            <input type="text" class="js-appearance-control" data-appearance-field="general.maxWidth" value="${settings.general.maxWidth}" />
            ${renderBoxSpacingInputs('general.padding', settings.general.padding)}
            <select class="js-appearance-control" data-appearance-field="general.alignment">
              <option value="left" selected>Left</option>
              <option value="center">Center</option>
              <option value="right">Right</option>
            </select>
            ${renderBoxSpacingInputs('general.margin', settings.general.margin)}
            <input type="text" class="js-appearance-control" data-appearance-field="styles.backgroundColor" value="${settings.styles.backgroundColor}" />
            <input type="text" class="js-appearance-control" data-appearance-field="styles.textColor" value="${settings.styles.textColor}" />
            <input type="text" class="js-appearance-control" data-appearance-field="styles.fontSize" value="${settings.styles.fontSize}" />
            <textarea class="js-appearance-control" data-appearance-field="customCss">${settings.customCss}</textarea>
          </div>

          <div class="js-tab-content zippio-hidden" data-tab="appearance-buttons">
            <input type="text" class="js-appearance-control" data-appearance-field="buttons.normal.backgroundColor" value="${settings.buttons.normal.backgroundColor}" />
            <input type="text" class="js-appearance-control" data-appearance-field="buttons.hover.backgroundColor" value="${settings.buttons.hover.backgroundColor}" />
            <input type="text" class="js-appearance-control" data-appearance-field="buttons.active.backgroundColor" value="${settings.buttons.active.backgroundColor}" />
          </div>
        </div>

        <input type="hidden" name="appearance" id="zippio-appearance-input" value='${serialized}' />
      </div>
    </form>
  `;
}

describe('parseAppearanceInput', () => {
  it('returns null for empty or invalid JSON', () => {
    const input = document.createElement('input');

    input.value = '';
    expect(parseAppearanceInput(input)).toBeNull();

    input.value = '{not-json';
    expect(parseAppearanceInput(input)).toBeNull();
  });
});

describe('cloneAppearanceSettings', () => {
  it('deep-clones settings without mutating the original', () => {
    const clone = cloneAppearanceSettings(FORM_APPEARANCE_DEFAULTS);

    clone.general.maxWidth = '999px';
    clone.buttons.normal.backgroundColor = '#ABCDEF';

    expect(FORM_APPEARANCE_DEFAULTS.general.maxWidth).toBe('inherit');
    expect(FORM_APPEARANCE_DEFAULTS.buttons.normal.backgroundColor).toBe('#000000');
  });
});

describe('bindAppearanceControls', () => {
  it('updates settings on change events from select controls', () => {
    document.body.innerHTML = createAppearancePanelMarkup();
    const panel = document.querySelector('#zippio-appearance-panel')!;

    let settings: FormAppearanceSettings = FORM_APPEARANCE_DEFAULTS;
    bindAppearanceControls(panel, {
      getSettings: () => settings,
      setSettings: (next) => {
        settings = next;
      },
      syncToInput: () => {},
    });

    const alignmentSelect = document.querySelector<HTMLSelectElement>(
      '[data-appearance-field="general.alignment"]',
    )!;
    alignmentSelect.value = 'right';
    alignmentSelect.dispatchEvent(new Event('change', { bubbles: true }));

    expect(settings.general.alignment).toBe('right');
    expect(settings.general.margin).toEqual(marginForAlignment('right'));

    const marginLeftInput = document.querySelector<HTMLInputElement>(
      '[data-appearance-field="general.margin.left"]',
    )!;
    expect(marginLeftInput.value).toBe('auto');
  });
});

describe('appearance path helpers', () => {
  it('reads and writes nested values by dot path', () => {
    const target: Record<string, unknown> = {
      general: { maxWidth: '800px' },
      buttons: { normal: { backgroundColor: '#000000' } },
    };

    expect(getValueAtPath(target, 'general.maxWidth')).toBe('800px');
    expect(getValueAtPath(target, 'buttons.normal.backgroundColor')).toBe('#000000');

    setValueAtPath(target, 'styles.textColor', '#111111');
    setValueAtPath(target, 'buttons.hover.textColor', '#FFFFFF');

    expect(target.styles).toEqual({ textColor: '#111111' });
    expect((target.buttons as Record<string, unknown>).hover).toEqual({ textColor: '#FFFFFF' });
  });
});

describe('appearance control serialization', () => {
  let hiddenInput: HTMLInputElement;
  let panel: HTMLElement;

  beforeEach(() => {
    document.body.innerHTML = createAppearancePanelMarkup();
    panel = document.querySelector('#zippio-appearance-panel')!;
    hiddenInput = document.querySelector<HTMLInputElement>('#zippio-appearance-input')!;
  });

  it('round-trips settings through read and write helpers', () => {
    const customSettings: FormAppearanceSettings = {
      ...FORM_APPEARANCE_DEFAULTS,
      theme: 'custom',
      general: {
        ...FORM_APPEARANCE_DEFAULTS.general,
        maxWidth: '640px',
        alignment: 'center',
      },
      styles: {
        ...FORM_APPEARANCE_DEFAULTS.styles,
        backgroundColor: '#F5F5F5',
        fontSize: '18px',
      },
      buttons: {
        ...FORM_APPEARANCE_DEFAULTS.buttons,
        normal: {
          ...FORM_APPEARANCE_DEFAULTS.buttons.normal,
          backgroundColor: '#123456',
        },
      },
    };

    writeAppearanceControls(panel, customSettings);
    const readBack = readAppearanceControls(panel, customSettings);

    expect(readBack.theme).toBe('custom');
    expect(readBack.general.maxWidth).toBe('640px');
    expect(readBack.general.alignment).toBe('center');
    expect(readBack.styles.backgroundColor).toBe('#F5F5F5');
    expect(readBack.styles.fontSize).toBe('18px');
    expect(readBack.buttons.normal.backgroundColor).toBe('#123456');
    expect(readBack.fields.error.borderColor).toBe(FORM_APPEARANCE_DEFAULTS.fields.error.borderColor);
  });

  it('serializes settings into the hidden appearance input', () => {
    const settings: FormAppearanceSettings = {
      ...FORM_APPEARANCE_DEFAULTS,
      theme: 'custom',
      general: {
        ...FORM_APPEARANCE_DEFAULTS.general,
        maxWidth: '700px',
      },
    };

    serializeAppearanceInput(hiddenInput, settings);

    expect(parseAppearanceInput(hiddenInput)).toEqual(settings);
    expect(JSON.parse(hiddenInput.value).general.maxWidth).toBe('700px');
  });
});

describe('applyControlChange', () => {
  it('selects Custom when a preset token value changes', () => {
    const updated = applyControlChange(FORM_APPEARANCE_DEFAULTS, 'styles.textColor', '#ABCDEF');

    expect(updated.theme).toBe('custom');
    expect(updated.styles.textColor).toBe('#ABCDEF');
  });
});

describe('initAppearanceTab', () => {
  afterEach(() => {
    delete (globalThis as typeof globalThis & { zippioAppearance?: unknown }).zippioAppearance;
  });

  beforeEach(() => {
    document.body.innerHTML = createAppearancePanelMarkup();
  });

  it('does nothing when the appearance panel is absent', () => {
    document.body.innerHTML = '<form></form>';

    expect(() => initAppearanceTab()).not.toThrow();
  });

  it('updates the hidden input when a control changes', () => {
    initAppearanceTab();

    const maxWidthInput = document.querySelector<HTMLInputElement>(
      '[data-appearance-field="general.maxWidth"]',
    )!;
    maxWidthInput.value = '900px';
    maxWidthInput.dispatchEvent(new Event('input', { bubbles: true }));

    const parsed = parseAppearanceInput(
      document.querySelector<HTMLInputElement>('#zippio-appearance-input')!,
    );

    expect(parsed?.general.maxWidth).toBe('900px');
  });

  it('preserves in-memory state when switching sub-tabs', () => {
    initAppearanceTab();

    const maxWidthInput = document.querySelector<HTMLInputElement>(
      '[data-appearance-field="general.maxWidth"]',
    )!;
    maxWidthInput.value = '720px';
    maxWidthInput.dispatchEvent(new Event('input', { bubbles: true }));

    document.querySelector<HTMLButtonElement>('[data-tab="appearance-buttons"]')?.click();

    const parsed = parseAppearanceInput(
      document.querySelector<HTMLInputElement>('#zippio-appearance-input')!,
    );

    expect(parsed?.general.maxWidth).toBe('720px');
    expect(
      document.querySelector<HTMLElement>('.js-tab-content[data-tab="appearance-buttons"]')?.classList.contains(
        'zippio-hidden',
      ),
    ).toBe(false);
  });

  it('serializes the latest control values before form submit', () => {
    initAppearanceTab();

    const backgroundInput = document.querySelector<HTMLInputElement>(
      '[data-appearance-field="styles.backgroundColor"]',
    )!;
    backgroundInput.value = '#EEEEEE';
    backgroundInput.dispatchEvent(new Event('input', { bubbles: true }));

    document.querySelector('form')?.dispatchEvent(new Event('submit', { bubbles: true }));

    const parsed = parseAppearanceInput(
      document.querySelector<HTMLInputElement>('#zippio-appearance-input')!,
    );

    expect(parsed?.styles.backgroundColor).toBe('#EEEEEE');
  });

  it('restores global defaults when reset is clicked', () => {
    const globalDefaults: FormAppearanceSettings = {
      ...FORM_APPEARANCE_DEFAULTS,
      general: {
        ...FORM_APPEARANCE_DEFAULTS.general,
        maxWidth: '640px',
      },
    };
    (globalThis as typeof globalThis & { zippioAppearance?: unknown }).zippioAppearance = {
      defaults: FORM_APPEARANCE_DEFAULTS,
      globalDefaults,
      appearance: FORM_APPEARANCE_DEFAULTS,
    };

    initAppearanceTab();

    const maxWidthInput = document.querySelector<HTMLInputElement>(
      '[data-appearance-field="general.maxWidth"]',
    )!;
    maxWidthInput.value = '1200px';
    maxWidthInput.dispatchEvent(new Event('input', { bubbles: true }));

    document.querySelector<HTMLButtonElement>('.js-appearance-reset')?.click();

    const parsed = parseAppearanceInput(
      document.querySelector<HTMLInputElement>('#zippio-appearance-input')!,
    )!;

    expect(parsed.general.maxWidth).toBe('640px');
    expect(maxWidthInput.value).toBe('640px');
  });
});

describe('look and brand controls', () => {
  it('lists eight fixed brand swatches', () => {
    expect(BRAND_SWATCHES).toHaveLength(8);
    expect(BRAND_SWATCHES).toContain('#E07A2F');
  });

  it('selecting Modern applies preset structure and the current brand color', () => {
    const start = getPresetSettings('minimal', '#E07A2F');
    const modern = selectAppearanceLook(start, 'modern');

    expect(modern.theme).toBe('modern');
    expect(modern.styles.borderRadius).toBe('4px');
    expect(modern.buttons.borderRadius).toBe('16px');
    expect(modern.brandColor).toBe('#E07A2F');
    expect(modern.buttons.normal.backgroundColor).toBe('#E07A2F');
    expect(modern.buttons.hover.backgroundColor).toBe('#B86427');
    expect(modern.fields.active.borderColor).toBe('#E07A2F');
  });

  it('selecting Custom keeps hand-edited tokens', () => {
    const modern = getPresetSettings('modern', '#E07A2F');
    const custom = selectAppearanceLook(modern, 'custom');

    expect(custom.theme).toBe('custom');
    expect(custom.styles.borderRadius).toBe('4px');
    expect(custom.buttons.normal.backgroundColor).toBe('#E07A2F');
  });

  it('updates only brandColor when the look is Custom', () => {
    const custom: FormAppearanceSettings = {
      ...getPresetSettings('minimal'),
      theme: 'custom',
      buttons: {
        ...getPresetSettings('minimal').buttons,
        normal: {
          ...getPresetSettings('minimal').buttons.normal,
          backgroundColor: '#ABCDEF',
        },
      },
    };

    const next = setAppearanceBrandColor(custom, '#0F6E6E');

    expect(next?.brandColor).toBe('#0F6E6E');
    expect(next?.buttons.normal.backgroundColor).toBe('#ABCDEF');
    expect(next?.calendar.selectedDayBackground).toBe('#0F6E6E');
    expect(next?.calendar.selectedDayColor).toBe('#FFFFFF');
  });

  it('writes Modern plus orange swatch into the hidden appearance input', () => {
    document.body.innerHTML = createAppearancePanelMarkup();

    initAppearanceTab();

    document.querySelector<HTMLButtonElement>('[data-appearance-look="modern"]')?.click();
    document.querySelector<HTMLButtonElement>('[data-brand-hex="#E07A2F"]')?.click();

    const parsed = parseAppearanceInput(
      document.querySelector<HTMLInputElement>('#zippio-appearance-input')!,
    );

    expect(parsed?.theme).toBe('modern');
    expect(parsed?.brandColor).toBe('#E07A2F');
    expect(parsed?.buttons.normal.backgroundColor).toBe('#E07A2F');
    expect(parsed?.buttons.hover.backgroundColor).toBe('#B86427');
    expect(parsed?.fields.borderColor).toBe('#E2E2E2');
    expect(parsed?.calendar.selectedDayBackground).toBe('#E07A2F');
    expect(parsed?.calendar.selectedDayColor).toBe('#000000');
  });

  it('keeps container chrome when switching between presets', () => {
    const customized: FormAppearanceSettings = {
      ...getPresetSettings('minimal', '#E07A2F'),
      styles: {
        ...getPresetSettings('minimal', '#E07A2F').styles,
        backgroundColor: '#F7F7F7',
        borderRadius: '12px',
        frameBorderTop: true,
        frameBorderRight: true,
        frameBorderBottom: true,
        frameBorderLeft: true,
        frameBorderColor: '#CCCCCC',
        frameBorderWidth: '2px',
      },
    };

    const modern = selectAppearanceLook(customized, 'modern');
    expect(modern.styles.backgroundColor).toBe('#F7F7F7');
    expect(modern.styles.borderRadius).toBe('12px');
    expect(modern.styles.fieldGap).toBe('32px');
    expect(modern.styles.boxShadow).toBe('0 8px 24px rgba(0, 0, 0, 0.08)');
    expect(modern.buttons.borderRadius).toBe('16px');

    const classic = selectAppearanceLook(customized, 'classic');
    expect(classic.styles.borderRadius).toBe('12px');
    expect(classic.fields.borderBottom).toBe(true);
    expect(classic.fields.borderTop).toBe(false);
    expect(classic.fields.inputPadding.left).toBe('0');
  });

  it('selects Custom when a sub-tab token changes on a preset', () => {
    document.body.innerHTML = createAppearancePanelMarkup(getPresetSettings('modern', '#E07A2F'));

    initAppearanceTab();

    const css = document.querySelector<HTMLTextAreaElement>('[data-appearance-field="customCss"]')!;
    css.value = '.zippio-container { outline: 1px solid red; }';
    css.dispatchEvent(new Event('input', { bubbles: true }));

    const parsed = parseAppearanceInput(
      document.querySelector<HTMLInputElement>('#zippio-appearance-input')!,
    );

    expect(parsed?.theme).toBe('custom');
    expect(
      document.querySelector<HTMLButtonElement>('[data-appearance-look="custom"]')?.getAttribute(
        'aria-pressed',
      ),
    ).toBe('true');
  });

  it('syncs aria-pressed on look buttons after a style is chosen', () => {
    document.body.innerHTML = createAppearancePanelMarkup();

    initAppearanceTab();

    document.querySelector<HTMLButtonElement>('[data-appearance-look="modern"]')?.click();

    const pressed = [...document.querySelectorAll<HTMLButtonElement>('.js-appearance-look')].map(
      (button) => ({
        look: button.getAttribute('data-appearance-look'),
        pressed: button.getAttribute('aria-pressed'),
      }),
    );

    expect(pressed).toEqual([
      { look: 'minimal', pressed: 'false' },
      { look: 'modern', pressed: 'true' },
      { look: 'classic', pressed: 'false' },
      { look: 'custom', pressed: 'false' },
    ]);
  });

  it('sets brand color when a theme palette chip is clicked', () => {
    document.body.innerHTML = createAppearancePanelMarkup(
      FORM_APPEARANCE_DEFAULTS,
      [{ color: '#0F6E6E', name: 'Teal', slug: 'teal' }],
    );

    initAppearanceTab();

    document.querySelector<HTMLButtonElement>('[data-brand-hex="#0F6E6E"]')?.click();

    const parsed = parseAppearanceInput(
      document.querySelector<HTMLInputElement>('#zippio-appearance-input')!,
    );

    expect(parsed?.brandColor).toBe('#0F6E6E');
    expect(parsed?.buttons.normal.backgroundColor).toBe('#0F6E6E');
  });
});
