import { readFileSync } from 'node:fs';
import path from 'node:path';
import { describe, expect, it } from 'vitest';

const stylePath = path.join(process.cwd(), 'src/scss/style.scss');
const styleScss = readFileSync(stylePath, 'utf-8');

describe('zippio-container box-sizing reset', () => {
  it('scopes border-box to the container, its pseudo-elements, and all descendants', () => {
    expect(styleScss).toMatch(
      /\.zippio-container\s*\{[\s\S]*?&,\s*[\s\S]*?&::before,\s*[\s\S]*?&::after,\s*[\s\S]*?\*,\s*[\s\S]*?\*::before,\s*[\s\S]*?\*::after\s*\{[\s\S]*?box-sizing:\s*border-box;/,
    );
  });

  it('scopes form design tokens to .zippio-container instead of :root', () => {
    expect(styleScss).not.toMatch(/:root\s*\{/);
    expect(styleScss).toMatch(
      /\.zippio-container\s*\{[\s\S]*--zippio-color-primary:\s*#FFA220;/,
    );
  });

  it('declares border-box only once in the public form stylesheet entry', () => {
    const matches = styleScss.match(/box-sizing:\s*border-box/g) ?? [];
    expect(matches).toHaveLength(1);
  });
});
