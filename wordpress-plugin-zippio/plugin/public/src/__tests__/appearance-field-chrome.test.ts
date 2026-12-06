import { readFileSync } from 'node:fs';
import path from 'node:path';
import { describe, expect, it } from 'vitest';

const stylePath = path.join(process.cwd(), 'src/scss/style.scss');
const styleScss = readFileSync(stylePath, 'utf-8');

describe('appearance field chrome in public stylesheet', () => {
  it('rounds messages from --zippio-message-border-radius', () => {
    expect(styleScss).toMatch(/\.zippio-message\s*\{[^}]*border-radius:\s*var\(--zippio-message-border-radius/);
  });

  it('uses container text color at rest and focus border color while focused', () => {
    const inputRule = styleScss.match(/\.zippio-input\s*\{([^}]+)\}/)?.[1] ?? '';
    const focusRule = styleScss.match(/\.zippio-input:focus\s*\{([^}]+)\}/)?.[1] ?? '';

    expect(inputRule).toContain('color: var(--zippio-container-color');
    expect(focusRule).toContain('border-color: var(--zippio-fields-focus-color');
    expect(focusRule).not.toMatch(/(?:^|\s)color:\s*var\(--zippio-fields-focus-color/);
  });

  it('matches select selected resting and open focus border treatment', () => {
    expect(styleScss).toMatch(/\.zippio-select-selected\s*\{[^}]*color:\s*var\(--zippio-container-color/);
    expect(styleScss).toMatch(
      /\.zippio-select\.zippio-select--opened \.zippio-select-selected\s*\{[^}]*border-color:\s*var\(--zippio-fields-focus-color/,
    );
  });
});