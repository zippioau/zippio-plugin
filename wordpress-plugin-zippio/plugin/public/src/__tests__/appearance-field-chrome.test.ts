import { readFileSync } from 'node:fs';
import path from 'node:path';
import { describe, expect, it } from 'vitest';

const stylePath = path.join(process.cwd(), 'src/scss/style.scss');
const styleScss = readFileSync(stylePath, 'utf-8');

describe('appearance field chrome in public stylesheet', () => {
  it('rounds messages from --cc-message-border-radius', () => {
    expect(styleScss).toMatch(/\.cc-message\s*\{[^}]*border-radius:\s*var\(--cc-message-border-radius/);
  });

  it('uses container text color at rest and focus border color while focused', () => {
    const inputRule = styleScss.match(/\.cc-input\s*\{([^}]+)\}/)?.[1] ?? '';
    const focusRule = styleScss.match(/\.cc-input:focus\s*\{([^}]+)\}/)?.[1] ?? '';

    expect(inputRule).toContain('color: var(--cc-container-color');
    expect(focusRule).toContain('border-color: var(--cc-fields-focus-color');
    expect(focusRule).not.toMatch(/(?:^|\s)color:\s*var\(--cc-fields-focus-color/);
  });

  it('matches select selected resting and open focus border treatment', () => {
    expect(styleScss).toMatch(/\.cc-select-selected\s*\{[^}]*color:\s*var\(--cc-container-color/);
    expect(styleScss).toMatch(
      /\.cc-select\.cc-select--opened \.cc-select-selected\s*\{[^}]*border-color:\s*var\(--cc-fields-focus-color/,
    );
  });
});