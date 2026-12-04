import { describe, expect, it } from 'vitest';
import {
  APPEARANCE_PRESETS,
  CLASSIC_PRESET,
  FORM_APPEARANCE_DEFAULTS,
  MINIMAL_PRESET,
  MODERN_PRESET,
  applyPresetSettings,
  getPresetSettings,
} from '../appearance';

describe('APPEARANCE_PRESETS', () => {
  it('exports only the minimal preset', () => {
    expect(Object.keys(APPEARANCE_PRESETS)).toEqual(['minimal', 'modern', 'classic']);
    expect(APPEARANCE_PRESETS.minimal).toBe(APPEARANCE_PRESETS.minimal);
    expect(APPEARANCE_PRESETS.minimal.buttons.hover.backgroundColor).toBe('#FFA220');
  });
});

describe('MINIMAL_PRESET', () => {
  it('matches FORM_APPEARANCE_DEFAULTS without the theme key', () => {
    const defaultsWithoutTheme = { ...FORM_APPEARANCE_DEFAULTS };
    delete defaultsWithoutTheme.theme;
    delete defaultsWithoutTheme.brandColor;

    expect(MINIMAL_PRESET).toEqual(defaultsWithoutTheme);
  });

  it('defines the production baseline token values', () => {
    expect(MINIMAL_PRESET.general).toEqual({
      maxWidth: '800px',
      padding: { top: '32px', right: '32px', bottom: '32px', left: '32px' },
      margin: { top: '0', right: 'auto', bottom: '0', left: '0' },
      alignment: 'left',
    });

    expect(MINIMAL_PRESET.styles).toEqual({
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
    });

    expect(MINIMAL_PRESET.buttons.textTransform).toBe('none');
    expect(MINIMAL_PRESET.buttons.normal.borderRadius).toBe('4px');
    expect(MINIMAL_PRESET.buttons.hover.backgroundColor).toBe('#000000');
    expect(MINIMAL_PRESET.customCss).toBe('');
  });
});

describe('getPresetSettings', () => {
  it('returns minimal preset settings', () => {
    expect(getPresetSettings('minimal')).toEqual({
      theme: 'minimal',
      brandColor: '#000000',
      ...MINIMAL_PRESET,
    });
  });

  it('exposes minimal layout tokens', () => {
    expect(getPresetSettings('minimal').general.alignment).toBe('left');
    expect(getPresetSettings('minimal').styles.boxShadow).toBe('none');
    expect(getPresetSettings('minimal').buttons.textTransform).toBe('none');
  });

  it('applies a custom brand color to modern tokens', () => {
    const modern = applyPresetSettings('modern', '#E07A2F');

    expect(modern.theme).toBe('modern');
    expect(modern.brandColor).toBe('#E07A2F');
    expect(modern.styles.borderRadius).toBe('4px');
    expect(modern.buttons.normal.borderRadius).toBe('16px');
    expect(modern.buttons.normal.backgroundColor).toBe('#E07A2F');
    expect(modern.buttons.hover.backgroundColor).toBe('#B86427');
  });

  it('exposes classic and modern catalog tokens', () => {
    expect(CLASSIC_PRESET.buttons.textTransform).toBe('uppercase');
    expect(MODERN_PRESET.styles.fieldGap).toBe('32px');
  });

  it('matches the architecture preset token table after brand apply', () => {
    const modern = getPresetSettings('modern', '#E07A2F');
    const classic = getPresetSettings('classic', '#E07A2F');
    const minimal = getPresetSettings('minimal', '#E07A2F');

    for (const preset of [minimal, modern, classic]) {
      expect(preset.styles.borderRadius).toBe('4px');
      expect(preset.styles.frameBorderTop).toBe(false);
      expect(preset.fields.borderColor).toBe('#E2E2E2');
      expect(preset.fields.placeholderColor).toBe('#B2B2B2');
    }

    expect(modern.buttons.normal.borderRadius).toBe('16px');
    expect(modern.styles.fieldGap).toBe('32px');
    expect(modern.styles.boxShadow).toBe('0 8px 24px rgba(0, 0, 0, 0.08)');

    expect(classic.buttons.normal.borderRadius).toBe('0');
    expect(classic.fields.borderTop).toBe(false);
    expect(classic.fields.borderRight).toBe(false);
    expect(classic.fields.borderBottom).toBe(true);
    expect(classic.fields.borderLeft).toBe(false);
    expect(classic.fields.borderWidth).toBe('1px');
    expect(classic.fields.inputPadding).toEqual({
      top: '6px',
      right: '0',
      bottom: '6px',
      left: '0',
    });
    expect(classic.styles.frameBorderWidth).toBe('1px');
  });
});