import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { initAppearanceTab } from '../appearance';
import { FORM_APPEARANCE_DEFAULTS } from '../appearance/defaults';
import {
  APPEARANCE_CUSTOM_CSS_STYLE_ID,
  applyAppearanceCustomCss,
  scopeCustomCss,
  scopeSelectorList,
} from '../appearance/scope-custom-css';
import { PREVIEW_FORM_SELECTOR } from '../appearance/preview-styles';
import type { FormAppearanceSettings } from '../appearance/types';

function createAppearancePanelWithCustomCss(customCss: string): string {
  const settings: FormAppearanceSettings = {
    ...FORM_APPEARANCE_DEFAULTS,
    customCss,
  };
  const serialized = JSON.stringify(settings);

  return `
    <form class="zippio-form">
      <div id="zippio-appearance-panel" class="zippio-appearance">
        <div class="zippio-tabs zippio-appearance__sub-tabs">
          <div class="zippio-tabs__nav">
            <div class="zippio-tabs__list">
              <button type="button" class="js-tab-button zippio-tabs__button zippio-tabs__button--active" data-tab="appearance-general">General</button>
            </div>
          </div>
          <div class="js-tab-content" data-tab="appearance-general">
            <input type="text" class="js-appearance-control" data-appearance-field="general.maxWidth" value="${settings.general.maxWidth}" />
            <textarea class="js-appearance-control" data-appearance-field="customCss">${customCss}</textarea>
          </div>
        </div>
        <textarea class="js-appearance-generated-css" readonly></textarea>
        <div id="zippio-appearance-preview" class="zippio-appearance__preview-root"></div>
        <input type="hidden" name="appearance" id="zippio-appearance-input" value='${serialized}' />
      </div>
    </form>
  `;
}

describe('scopeCustomCss', () => {
  it('scopes descendant selectors under the preview container', () => {
    const scoped = scopeCustomCss('.zippio-submit { color: red; }');

    expect(scoped).toBe(`${PREVIEW_FORM_SELECTOR} .zippio-submit { color: red; }`);
  });

  it('scopes container root selectors without a descendant combinator', () => {
    const scoped = scopeCustomCss('.zippio-container { color: red; }');

    expect(scoped).toBe(`${PREVIEW_FORM_SELECTOR} { color: red; }`);
  });

  it('handles comma-separated selectors independently', () => {
    const scoped = scopeSelectorList('.zippio-container, .zippio-submit', PREVIEW_FORM_SELECTOR);

    expect(scoped).toBe(`${PREVIEW_FORM_SELECTOR}, ${PREVIEW_FORM_SELECTOR} .zippio-submit`);
  });

  it('scopes rules inside grouping at-rules without dropping the following rule', () => {
    const scoped = scopeCustomCss(
      '/* mobile */\n@media (max-width: 600px) { .zippio-submit { width: 100%; } }\n.zippio-input { color: red; }',
      '.zippio-container[data-form-id="15"]',
    );

    expect(scoped).toBe(
      '@media (max-width: 600px) {\n.zippio-container[data-form-id="15"] .zippio-submit { width: 100%; }\n}\n' +
        '.zippio-container[data-form-id="15"] .zippio-input { color: red; }',
    );
  });

  it('keeps non-grouping at-rules unscoped', () => {
    const scoped = scopeCustomCss(
      '@keyframes pulse { from { opacity: 0; } to { opacity: 1; } } .zippio-submit { animation: pulse 1s; }',
      '.zippio-container[data-form-id="15"]',
    );

    expect(scoped).toBe(
      '@keyframes pulse { from { opacity: 0; } to { opacity: 1; } }\n' +
        '.zippio-container[data-form-id="15"] .zippio-submit { animation: pulse 1s; }',
    );
  });
});

describe('applyAppearanceCustomCss', () => {
  it('injects a style element with scoped rules into the preview host', () => {
    const host = document.createElement('div');
    applyAppearanceCustomCss(host, '.zippio-submit { color: red; }');

    const styleEl = host.querySelector<HTMLStyleElement>(`#${APPEARANCE_CUSTOM_CSS_STYLE_ID}`);
    expect(styleEl).not.toBeNull();
    expect(styleEl?.textContent).toContain(`${PREVIEW_FORM_SELECTOR} .zippio-submit { color: red; }`);
  });

  it('removes the style element when custom CSS is cleared', () => {
    const host = document.createElement('div');
    applyAppearanceCustomCss(host, '.zippio-submit { color: red; }');
    applyAppearanceCustomCss(host, '');

    expect(host.querySelector(`#${APPEARANCE_CUSTOM_CSS_STYLE_ID}`)).toBeNull();
  });
});

describe('initAppearanceTab custom CSS preview', () => {
  afterEach(() => {
    vi.useRealTimers();
  });

  beforeEach(() => {
    document.body.innerHTML = createAppearancePanelWithCustomCss('.zippio-submit { color: red; }');
  });

  it('applies scoped additional CSS to the live preview on init', () => {
    initAppearanceTab();

    const previewRoot = document.querySelector('#zippio-appearance-preview');
    const styleEl = previewRoot?.querySelector<HTMLStyleElement>(`#${APPEARANCE_CUSTOM_CSS_STYLE_ID}`);

    expect(styleEl).not.toBeNull();
    expect(styleEl?.textContent).toContain(`${PREVIEW_FORM_SELECTOR} .zippio-submit { color: red; }`);
  });

  it('updates additional CSS after a debounced control change', async () => {
    vi.useFakeTimers();
    initAppearanceTab();

    const customCssField = document.querySelector<HTMLTextAreaElement>(
      '[data-appearance-field="customCss"]',
    )!;
    customCssField.value = '.zippio-container { background: black; }';
    customCssField.dispatchEvent(new Event('input', { bubbles: true }));

    await vi.advanceTimersByTimeAsync(150);

    const styleEl = document.querySelector<HTMLStyleElement>(`#${APPEARANCE_CUSTOM_CSS_STYLE_ID}`);
    expect(styleEl?.textContent).toContain(`${PREVIEW_FORM_SELECTOR} { background: black; }`);
  });
});
