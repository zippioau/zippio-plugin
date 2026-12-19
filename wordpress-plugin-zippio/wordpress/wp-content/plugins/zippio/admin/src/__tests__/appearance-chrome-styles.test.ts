import { readFileSync } from 'node:fs';
import path from 'node:path';
import { describe, expect, it } from 'vitest';

const appearanceScssPath = path.join(process.cwd(), 'src/scss/_appearance.scss');
const appearanceScss = readFileSync(appearanceScssPath, 'utf-8');

describe('appearance chrome styles', () => {
  it('sizes palette chips like brand swatches', () => {
    const chipRule = appearanceScss.match(/&__palette-chip\s*\{([^}]+)\}/);
    expect(chipRule?.[1]).toContain('width: 32px');
    expect(chipRule?.[1]).toContain('height: 32px');
    expect(chipRule?.[1]).toContain('border: 2px solid #c3c4c7');
    expect(chipRule?.[1]).toContain('border-radius: 4px');
  });

  it('keeps brand swatches at 32 by 32', () => {
    const swatchRule = appearanceScss.match(/&__brand-swatch\s*\{([^}]+)\}/);
    expect(swatchRule?.[1]).toContain('width: 32px');
    expect(swatchRule?.[1]).toContain('height: 32px');
  });

  it('highlights the pressed style button via aria-pressed, including hover and focus', () => {
    const lookChoicesRule = appearanceScss.match(/&__look-choices\s*\{([\s\S]*?)\n {2}\}/);
    const block = lookChoicesRule?.[1] ?? '';
    expect(block).toContain(".button[aria-pressed='true']");
    expect(block).toContain(".button[aria-pressed='true']:hover");
    expect(block).toContain(".button[aria-pressed='true']:focus");
    expect(block).toContain('border-color: var(--wp-admin-theme-color-darker-20)');
    expect(block).toContain('background: var(--wp-admin-theme-color-darker-20)');
    expect(block).toContain('color: #fff');
  });
});