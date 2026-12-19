import { describe, expect, it } from 'vitest';
import { previewContainerFontFamily, resolveThemeFontFamily } from '../appearance/theme-font';

describe('resolveThemeFontFamily', () => {
  it('returns a concrete typography font family', () => {
    expect(resolveThemeFontFamily({ fontFamily: 'Georgia, serif' })).toBe('Georgia, serif');
  });

  it('resolves wp preset font vars from presets', () => {
    expect(
      resolveThemeFontFamily(
        { fontFamily: 'var(--wp--preset--font-family--heading)' },
        [{ slug: 'heading', fontFamily: 'Inter, sans-serif' }],
      ),
    ).toBe('Inter, sans-serif');
  });

  it('returns empty when var cannot resolve', () => {
    expect(resolveThemeFontFamily({ fontFamily: 'var(--wp--preset--font-family--missing)' })).toBe(
      '',
    );
  });
});

describe('previewContainerFontFamily', () => {
  it('uses stored family for custom theme', () => {
    expect(
      previewContainerFontFamily(
        { theme: 'custom', styles: { fontFamily: 'Comic Sans MS' } },
        'Inter, sans-serif',
      ),
    ).toBe('Comic Sans MS');
  });

  it('omits preset family when theme font is unavailable', () => {
    expect(
      previewContainerFontFamily(
        { theme: 'minimal', styles: { fontFamily: 'system-ui' } },
        '',
      ),
    ).toBeUndefined();
  });
});