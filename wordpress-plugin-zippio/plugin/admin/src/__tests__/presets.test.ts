import { describe, expect, it } from 'vitest';
import {
  APPEARANCE_PRESETS,
  FORM_APPEARANCE_DEFAULTS,
  MINIMAL_PRESET,
  getPresetSettings,
} from '../appearance';

describe('APPEARANCE_PRESETS', () => {
  it('exports only the minimal preset', () => {
    expect(Object.keys(APPEARANCE_PRESETS)).toEqual(['minimal']);
    expect(APPEARANCE_PRESETS.minimal).toBe(MINIMAL_PRESET);
  });
});

describe('MINIMAL_PRESET', () => {
  it('matches FORM_APPEARANCE_DEFAULTS without the theme key', () => {
    const defaultsWithoutTheme = (({ theme: _theme, ...rest }) => rest)(FORM_APPEARANCE_DEFAULTS);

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
    expect(MINIMAL_PRESET.buttons.hover.backgroundColor).toBe('#FFA220');
    expect(MINIMAL_PRESET.customCss).toBe('');
  });
});

describe('getPresetSettings', () => {
  it('returns minimal preset settings', () => {
    expect(getPresetSettings('minimal')).toEqual({
      theme: 'minimal',
      ...MINIMAL_PRESET,
    });
  });

  it('exposes minimal layout tokens', () => {
    expect(getPresetSettings('minimal').general.alignment).toBe('left');
    expect(getPresetSettings('minimal').styles.boxShadow).toBe('none');
    expect(getPresetSettings('minimal').buttons.textTransform).toBe('none');
  });
});
