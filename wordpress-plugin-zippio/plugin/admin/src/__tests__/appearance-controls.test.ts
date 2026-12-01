import { afterEach, beforeEach, describe, expect, it } from 'vitest';
import { FORM_APPEARANCE_DEFAULTS, initAppearanceTab } from '../appearance';
import type { FormAppearanceSettings } from '../appearance';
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
              <button type="button" class="js-tab-button zippio-tabs__button" data-tab="appearance-styles">Styles</button>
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
            <textarea class="js-appearance-control" data-appearance-field="customCss">${settings.customCss}</textarea>
          </div>

          <div class="js-tab-content zippio-hidden" data-tab="appearance-styles">
            <input type="text" class="js-appearance-control" data-appearance-field="styles.backgroundColor" value="${settings.styles.backgroundColor}" />
            <input type="text" class="js-appearance-control" data-appearance-field="styles.textColor" value="${settings.styles.textColor}" />
            <input type="text" class="js-appearance-control" data-appearance-field="styles.fontSize" value="${settings.styles.fontSize}" />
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

    expect(FORM_APPEARANCE_DEFAULTS.general.maxWidth).toBe('800px');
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
    expect(readBack.fields.focusRingColor).toBe(FORM_APPEARANCE_DEFAULTS.fields.focusRingColor);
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
  it('updates token values without changing theme metadata', () => {
    const updated = applyControlChange(FORM_APPEARANCE_DEFAULTS, 'styles.textColor', '#ABCDEF');

    expect(updated.theme).toBe('minimal');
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

    document.querySelector<HTMLButtonElement>('[data-tab="appearance-styles"]')?.click();

    const parsed = parseAppearanceInput(
      document.querySelector<HTMLInputElement>('#zippio-appearance-input')!,
    );

    expect(parsed?.general.maxWidth).toBe('720px');
    expect(
      document.querySelector<HTMLElement>('.js-tab-content[data-tab="appearance-styles"]')?.classList.contains(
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
