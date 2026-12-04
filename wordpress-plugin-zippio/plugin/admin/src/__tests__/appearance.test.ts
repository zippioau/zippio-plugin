import { describe, expect, it } from 'vitest';
import {
  APPEARANCE_ALIGNMENTS,
  APPEARANCE_BORDER_STYLES,
  APPEARANCE_TEXT_TRANSFORMS,
  APPEARANCE_THEMES,
  DEFAULT_APPEARANCE_THEME,
  FORM_APPEARANCE_DEFAULTS,
  isCustomAppearanceSettings,
  isPresetAppearanceSettings,
  type CustomAppearanceSettings,
  type FormAppearanceSettings,
  type PresetAppearanceSettings,
} from '../appearance';

describe('appearance constants', () => {
  it('exports theme and enum lists matching the schema', () => {
    expect(APPEARANCE_THEMES).toEqual(['minimal', 'modern', 'classic', 'custom']);
    expect(APPEARANCE_ALIGNMENTS).toEqual(['left', 'center', 'right']);
    expect(APPEARANCE_BORDER_STYLES).toEqual(['none', 'solid', 'dashed', 'dotted']);
    expect(APPEARANCE_TEXT_TRANSFORMS).toEqual(['none', 'uppercase', 'lowercase', 'capitalize']);
    expect(DEFAULT_APPEARANCE_THEME).toBe('minimal');
  });
});

describe('FORM_APPEARANCE_DEFAULTS', () => {
  it('uses the minimal theme with expected top-level keys', () => {
    expect(FORM_APPEARANCE_DEFAULTS.theme).toBe('minimal');
    expect(FORM_APPEARANCE_DEFAULTS).toMatchObject({
      general: expect.any(Object),
      styles: expect.any(Object),
      fields: expect.any(Object),
      buttons: expect.any(Object),
      messages: expect.any(Object),
      customCss: '',
    });
  });

  it('matches the minimal preset token values', () => {
    expect(FORM_APPEARANCE_DEFAULTS.general).toEqual({
      maxWidth: '800px',
      padding: { top: '32px', right: '32px', bottom: '32px', left: '32px' },
      margin: { top: '0', right: 'auto', bottom: '0', left: '0' },
      alignment: 'left',
    });

    expect(FORM_APPEARANCE_DEFAULTS.styles).toEqual({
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
    expect(FORM_APPEARANCE_DEFAULTS.fields).toMatchObject({
      borderTop: true,
      borderRight: true,
      borderBottom: true,
      borderLeft: true,
    });
    expect(FORM_APPEARANCE_DEFAULTS.buttons).toMatchObject({
      borderWidth: '1px',
      borderTop: true,
      borderRight: true,
      borderBottom: true,
      borderLeft: true,
    });

    expect(FORM_APPEARANCE_DEFAULTS.fields.borderStyle).toBe('solid');
    expect(FORM_APPEARANCE_DEFAULTS.fields.focusRingColor).toBe('rgba(0, 0, 0, 0.35)');
    expect(FORM_APPEARANCE_DEFAULTS.brandColor).toBe('#000000');
    expect(FORM_APPEARANCE_DEFAULTS.buttons.hover.backgroundColor).toBe('#000000');
    expect(FORM_APPEARANCE_DEFAULTS.buttons.textTransform).toBe('none');
    expect(FORM_APPEARANCE_DEFAULTS.messages.success.backgroundColor).toBe('#4CAF50');
    expect(FORM_APPEARANCE_DEFAULTS.messages.error.backgroundColor).toBe('#F44336');
  });

  it('includes all button states and message variants', () => {
    expect(FORM_APPEARANCE_DEFAULTS.buttons.normal).toMatchObject({
      backgroundColor: '#000000',
      textColor: '#FFFFFF',
      borderColor: '#000000',
      borderRadius: '4px',
    });
    expect(FORM_APPEARANCE_DEFAULTS.buttons.hover).toMatchObject({
      backgroundColor: '#000000',
      borderRadius: '4px',
    });
    expect(FORM_APPEARANCE_DEFAULTS.buttons.active).toMatchObject({
      backgroundColor: '#000000',
      borderRadius: '4px',
    });
    expect(FORM_APPEARANCE_DEFAULTS.messages.success).toMatchObject({
      backgroundColor: '#4CAF50',
      textColor: '#FFFFFF',
      borderColor: '#4CAF50',
    });
    expect(FORM_APPEARANCE_DEFAULTS.messages.error).toMatchObject({
      backgroundColor: '#F44336',
      textColor: '#FFFFFF',
      borderColor: '#F44336',
    });
  });
});

describe('appearance type guards', () => {
  const presetSettings: PresetAppearanceSettings = {
    ...FORM_APPEARANCE_DEFAULTS,
    theme: 'minimal',
  };

  const customSettings: CustomAppearanceSettings = {
    ...FORM_APPEARANCE_DEFAULTS,
    theme: 'custom',
  };

  it('identifies custom appearance settings', () => {
    expect(isCustomAppearanceSettings(customSettings)).toBe(true);
    expect(isCustomAppearanceSettings(presetSettings)).toBe(false);
  });

  it('identifies preset appearance settings', () => {
    expect(isPresetAppearanceSettings(presetSettings)).toBe(true);
    expect(isPresetAppearanceSettings(customSettings)).toBe(false);
  });

  it('narrows FormAppearanceSettings by theme', () => {
    const settingsVariants: FormAppearanceSettings[] = [customSettings, presetSettings];

    for (const settings of settingsVariants) {
      if (isCustomAppearanceSettings(settings)) {
        expect(settings.theme).toBe('custom');
      } else if (isPresetAppearanceSettings(settings)) {
        expect(settings.theme).toBe('minimal');
      } else {
        throw new Error('Expected settings to match a known appearance theme variant');
      }
    }
  });
});
