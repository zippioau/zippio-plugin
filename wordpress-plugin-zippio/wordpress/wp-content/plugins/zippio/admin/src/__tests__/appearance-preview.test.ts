import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { initAppearanceTab } from '../appearance';
import { applyAppearanceGeneratedCss, applyAppearanceStyles } from '../appearance/apply-styles';
import { applyBrandToPreset } from '../appearance/brand';
import { FORM_APPEARANCE_DEFAULTS } from '../appearance/defaults';
import { getPresetSettings } from '../appearance/presets';
import { createFormPreviewMarkup } from '../appearance/form-preview-markup';
import { createPreviewMarkup } from '../appearance/preview-markup';
import { resolvePreviewFormFields } from '../appearance/preview-fields';
import {
  PREVIEW_FORM_SELECTOR,
  generateCss,
  getThemeClassName,
  settingsToCssVars,
} from '../appearance/preview-styles';
import type { FormAppearanceSettings } from '../appearance/types';
import { EMPTY_BOX_SPACING } from './appearance-test-helpers';

function createAppearancePanelWithPreviewMarkup(
  settings: FormAppearanceSettings = FORM_APPEARANCE_DEFAULTS,
): string {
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
            <input type="text" class="js-appearance-control" data-appearance-field="styles.backgroundColor" value="${settings.styles.backgroundColor}" />
          </div>
        </div>

        <textarea class="js-appearance-generated-css" readonly></textarea>
        <div id="zippio-appearance-preview" class="zippio-appearance__preview-root"></div>
        <input type="hidden" name="appearance" id="zippio-appearance-input" value='${serialized}' />
      </div>
    </form>
  `;
}

describe('getThemeClassName', () => {
  it('maps appearance themes to public CSS classes', () => {
    expect(getThemeClassName('minimal')).toBe('zippio-theme-minimal');
    expect(getThemeClassName('custom')).toBe('zippio-theme-custom');
  });
});

describe('settingsToCssVars', () => {
  it('maps minimal settings to CSS custom properties', () => {
    const vars = settingsToCssVars(FORM_APPEARANCE_DEFAULTS);

    expect(vars['--zippio-container-max-width']).toBe('inherit');
    expect(vars['--zippio-container-padding']).toBe('0 0 0 0');
    expect(vars['--zippio-container-background']).toBe('#FFFFFF');
    expect(vars['--zippio-button-bg']).toBe('#000000');
    expect(vars['--zippio-button-hover-bg']).toBe('#000000');
    expect(vars['--zippio-message-success-bg']).toBe('#4CAF50');
    expect(vars['--zippio-fields-border-top']).toContain('1px');
    expect(vars['--zippio-button-border-top']).toContain('1px');
    expect(vars['--zippio-container-margin']).toBe('0 auto 0 auto');
    expect(vars['--zippio-fields-button-gap']).toBe('32px');
    expect(vars['--zippio-button-message-gap']).toBe('32px');
    expect(vars['--zippio-fields-gap']).toBe('20px');
    expect(vars['--zippio-container-border-top']).toBe('0');
    expect(vars['--zippio-container-border-right']).toBe('0');
    expect(vars['--zippio-container-border-bottom']).toBe('0');
    expect(vars['--zippio-container-border-left']).toBe('0');
    expect(vars['--zippio-container-font-family']).toBeUndefined();
    expect(vars['--zippio-input-width']).toBe('100%');
    expect(vars['--zippio-input-min-width']).toBe('auto');
    expect(vars['--zippio-input-height']).toBe('auto');
    expect(vars['--zippio-button-width']).toBe('100%');
    expect(vars['--zippio-button-min-width']).toBe('auto');
    expect(vars['--zippio-button-height']).toBe('auto');
    expect(vars['--zippio-calendar-background']).toBe('#FFFFFF');
    expect(vars['--zippio-calendar-day-selected-background']).toBe('#000000');
    expect(vars['--zippio-calendar-day-selected-color']).toBe('#FFFFFF');
    expect(vars['--zippio-calendar-day-today-background']).toBe('#959EA9');
    expect(vars['--zippio-calendar-day-today-color']).toBe('#FFFFFF');
    expect(vars['--zippio-calendar-day-hover-background']).toBe('#E6E6E6');
    expect(vars['--zippio-calendar-day-hover-color']).toBe('#000000');
  });

  it('uses resolved theme font for preset previews when provided', () => {
    const vars = settingsToCssVars(FORM_APPEARANCE_DEFAULTS, 'Inter, sans-serif');

    expect(vars['--zippio-container-font-family']).toBe('Inter, sans-serif');
  });

  it('reflects control changes in CSS variables', () => {
    const vars = settingsToCssVars({
      ...FORM_APPEARANCE_DEFAULTS,
      theme: 'custom',
      general: {
        ...FORM_APPEARANCE_DEFAULTS.general,
        maxWidth: '640px',
        alignment: 'center',
        margin: EMPTY_BOX_SPACING,
      },
      styles: {
        ...FORM_APPEARANCE_DEFAULTS.styles,
        backgroundColor: '#F0F0F0',
        frameBorderTop: true,
      },
    });

    expect(vars['--zippio-container-max-width']).toBe('640px');
    expect(vars['--zippio-container-background']).toBe('#F0F0F0');
    expect(vars['--zippio-container-margin']).toBe('0 auto 0 auto');
    expect(vars['--zippio-container-border-top']).toBe('1px solid #E2E2E2');
  });

  it('maps brand color onto preset-driven button and field CSS variables', () => {
    const settings = applyBrandToPreset(getPresetSettings('modern'), '#E07A2F');
    const vars = settingsToCssVars(settings);

    expect(vars['--zippio-button-bg']).toBe('#E07A2F');
    expect(vars['--zippio-button-hover-bg']).toBe('#B86427');
    expect(vars['--zippio-fields-border-color']).toBe('#E2E2E2');
    expect(vars['--zippio-input-active-border-color']).toBe('#E07A2F');
    expect(vars['--zippio-input-active-color']).toBe('#E07A2F');
  });

  it('splits container radius from input and message radius', () => {
    const settings = {
      ...getPresetSettings('modern', '#E07A2F'),
      styles: {
        ...getPresetSettings('modern', '#E07A2F').styles,
        borderRadius: '4px',
      },
      buttons: {
        ...getPresetSettings('modern', '#E07A2F').buttons,
        borderRadius: '16px',
      },
    };
    const vars = settingsToCssVars(settings);

    expect(vars['--zippio-container-border-radius']).toBe('4px');
    expect(vars['--zippio-input-border-radius']).toBe('16px');
    expect(vars['--zippio-message-border-radius']).toBe('16px');
  });

  it('maps right alignment to trailing-edge margins', () => {
    const vars = settingsToCssVars({
      ...FORM_APPEARANCE_DEFAULTS,
      general: {
        ...FORM_APPEARANCE_DEFAULTS.general,
        alignment: 'right',
        margin: EMPTY_BOX_SPACING,
      },
    });

    expect(vars['--zippio-container-margin']).toBe('0 0 0 auto');
  });
});

describe('generateCss', () => {
  it('outputs a scoped CSS block with theme comment and variables', () => {
    const css = generateCss(FORM_APPEARANCE_DEFAULTS);

    expect(css).toContain('/* Theme: minimal (zippio-theme-minimal) */');
    expect(css).toContain(`${PREVIEW_FORM_SELECTOR} {`);
    expect(css).toContain('  --zippio-container-max-width: inherit;');
    expect(css).toContain('  --zippio-button-hover-bg: #000000;');
    expect(css).toContain('  --zippio-message-error-border: #F44336;');
  });

  it('updates generated CSS when settings change', () => {
    const css = generateCss({
      ...FORM_APPEARANCE_DEFAULTS,
      theme: 'custom',
      buttons: {
        ...FORM_APPEARANCE_DEFAULTS.buttons,
        normal: {
          ...FORM_APPEARANCE_DEFAULTS.buttons.normal,
          backgroundColor: '#123456',
        },
      },
    });

    expect(css).toContain('/* Theme: custom (zippio-theme-custom) */');
    expect(css).toContain('  --zippio-button-bg: #123456;');
  });

  it('supports a custom selector', () => {
    const css = generateCss(FORM_APPEARANCE_DEFAULTS, '.zippio-container[data-form-id="42"]');

    expect(css).toContain('.zippio-container[data-form-id="42"] {');
  });
});

describe('applyAppearanceStyles', () => {
  it('applies theme class and data-form-id without inline CSS variables', () => {
    const container = document.createElement('div');
    container.style.setProperty('--zippio-container-padding', '1px');
    applyAppearanceStyles(container, getPresetSettings('minimal'));

    expect(container.className).toBe('zippio-container zippio-theme-minimal');
    expect(container.dataset.formId).toBe('preview');
    expect(container.getAttribute('style')).toBeNull();
  });

  it('applies custom theme classes', () => {
    const customContainer = document.createElement('div');
    applyAppearanceStyles(customContainer, {
      ...FORM_APPEARANCE_DEFAULTS,
      theme: 'custom',
      buttons: {
        ...FORM_APPEARANCE_DEFAULTS.buttons,
        normal: {
          ...FORM_APPEARANCE_DEFAULTS.buttons.normal,
          backgroundColor: '#123456',
        },
      },
    });
    expect(customContainer.className).toBe('zippio-container zippio-theme-custom');
    expect(customContainer.getAttribute('style')).toBeNull();
  });
});

describe('applyAppearanceGeneratedCss', () => {
  it('injects scoped generated CSS into a style element on the preview host', () => {
    const host = document.createElement('div');
    const container = document.createElement('div');
    host.appendChild(container);

    applyAppearanceGeneratedCss(host, {
      ...FORM_APPEARANCE_DEFAULTS,
      buttons: {
        ...FORM_APPEARANCE_DEFAULTS.buttons,
        normal: {
          ...FORM_APPEARANCE_DEFAULTS.buttons.normal,
          backgroundColor: '#123456',
        },
      },
    });

    const styleEl = host.querySelector<HTMLStyleElement>('#zippio-appearance-generated-css');
    expect(styleEl?.textContent).toContain('--zippio-button-bg: #123456;');
    expect(styleEl?.textContent).toContain('.zippio-container[data-form-id="preview"]');
  });
});

describe('createFormPreviewMarkup', () => {
  it('renders saved form fields without name attributes', () => {
    const markup = createFormPreviewMarkup([
      {
        type: 'text',
        label: 'Full name',
        variable: 'full_name',
        placeholder: 'Jane Doe',
        is_required: true,
      },
      {
        type: 'email',
        label: 'Email',
        variable: 'email',
        placeholder: 'jane@example.com',
      },
    ]);

    expect(markup).toContain('Full name');
    expect(markup).toContain('placeholder="Jane Doe"');
    expect(markup).toContain('zippio-field--required');
    expect(markup).not.toContain('name=');
  });

  it('renders date fields with preview-safe field variable metadata', () => {
    const markup = createFormPreviewMarkup([
      {
        type: 'date',
        label: 'Preferred date',
        variable: 'preferred_date',
      },
    ]);

    expect(markup).toContain('js-zippio-datepicker');
    expect(markup).toContain('data-field-variable="preferred_date"');
    expect(markup).not.toContain('name=');
  });
});

describe('resolvePreviewFormFields', () => {
  it('prefers the live fields hidden input over localized form data', () => {
    (globalThis as typeof globalThis & { zippioFormData?: unknown }).zippioFormData = {
      fields: [{ type: 'text', label: 'Saved', variable: 'saved' }],
    };

    document.body.innerHTML = `
      <form>
        <input type="hidden" name="fields" value='[{"type":"text","label":"Live","variable":"live"}]' />
        <div id="zippio-appearance-panel"></div>
      </form>
    `;

    expect(resolvePreviewFormFields()?.[0]?.label).toBe('Live');
  });

  it('falls back to appearance payload fields when no form builder is on the page', () => {
    delete (globalThis as typeof globalThis & { zippioFormData?: unknown }).zippioFormData;
    (globalThis as typeof globalThis & { zippioAppearance?: unknown }).zippioAppearance = {
      formFields: [{ type: 'text', label: 'Wizard', variable: 'wizard' }],
    };

    document.body.innerHTML = '<div id="zippio-appearance-panel"></div>';

    expect(resolvePreviewFormFields()?.[0]?.label).toBe('Wizard');
  });
});

describe('createPreviewMarkup', () => {
  it('includes sample fields, submit button, and message placeholders', () => {
    const markup = createPreviewMarkup();

    expect(markup).toContain('zippio-field');
    expect(markup).toContain('type="text"');
    expect(markup).toContain('type="email"');
    expect(markup).toContain('<select');
    expect(markup).toContain('<textarea');
    expect(markup).toContain('zippio-submit');
    expect(markup).toContain('zippio-message--success');
    expect(markup).toContain('zippio-message--error');
    expect(markup).not.toContain('preview-controls');
    expect(markup).not.toContain('hidden');
  });
});

describe('initAppearanceTab live preview', () => {
  afterEach(() => {
    vi.useRealTimers();
    delete (globalThis as typeof globalThis & { zippioAppearance?: unknown }).zippioAppearance;
  });

  beforeEach(() => {
    document.body.innerHTML = createAppearancePanelWithPreviewMarkup();
  });

  it('renders preview markup and generated CSS on init', () => {
    initAppearanceTab();

    const previewContainer = document.querySelector('#zippio-appearance-preview .zippio-container');
    const generatedCss = document.querySelector<HTMLTextAreaElement>('.js-appearance-generated-css');

    expect(previewContainer).not.toBeNull();
    expect(previewContainer?.className).toBe('zippio-container zippio-theme-minimal');
    expect(generatedCss?.value).toContain('--zippio-container-max-width: inherit');
    expect(generatedCss?.value).toContain('/* Theme: minimal (zippio-theme-minimal) */');
  });

  it('updates generated CSS after a debounced control change', async () => {
    vi.useFakeTimers();
    initAppearanceTab();

    const backgroundInput = document.querySelector<HTMLInputElement>(
      '[data-appearance-field="styles.backgroundColor"]',
    )!;
    backgroundInput.value = '#ABCDEF';
    backgroundInput.dispatchEvent(new Event('input', { bubbles: true }));

    await vi.advanceTimersByTimeAsync(150);

    const generatedCss = document.querySelector<HTMLTextAreaElement>('.js-appearance-generated-css');
    expect(generatedCss?.value).toContain('--zippio-container-background: #ABCDEF');
  });

  it('always shows success and error message previews', () => {
    initAppearanceTab();

    const successMessage = document.querySelector('.zippio-preview-message--success');
    const errorMessage = document.querySelector('.zippio-preview-message--error');

    expect(successMessage).not.toBeNull();
    expect(errorMessage).not.toBeNull();
    expect(successMessage?.hasAttribute('hidden')).toBe(false);
    expect(errorMessage?.hasAttribute('hidden')).toBe(false);
  });

  it('keeps the preview out of the editor form submission', () => {
    initAppearanceTab();

    const editorForm = document.querySelector<HTMLFormElement>('form.zippio-form')!;
    const previewRoot = document.querySelector('#zippio-appearance-preview')!;

    expect(previewRoot.querySelector('.zippio-form')).not.toBeNull();
    expect(previewRoot.querySelector('form')).toBeNull();
    expect(previewRoot.querySelectorAll('[name]')).toHaveLength(0);
    expect([...new FormData(editorForm).keys()]).toEqual(['appearance']);
  });

  it('prevents Enter in preview inputs from submitting the editor form', () => {
    initAppearanceTab();

    const previewInput = document.querySelector<HTMLInputElement>('#zippio-appearance-preview input')!;
    const event = new KeyboardEvent('keydown', { key: 'Enter', bubbles: true, cancelable: true });
    previewInput.dispatchEvent(event);

    expect(event.defaultPrevented).toBe(true);
  });

  it('renders real form fields when form data is available', () => {
    (globalThis as typeof globalThis & { zippioFormData?: unknown }).zippioFormData = {
      fields: [{ type: 'text', label: 'Company', variable: 'company', placeholder: 'Acme' }],
    };

    document.body.innerHTML = createAppearancePanelWithPreviewMarkup();
    initAppearanceTab();

    const previewRoot = document.querySelector('#zippio-appearance-preview')!;
    expect(previewRoot.textContent).toContain('Company');
    expect(previewRoot.textContent).not.toContain('Full name');
  });
});
