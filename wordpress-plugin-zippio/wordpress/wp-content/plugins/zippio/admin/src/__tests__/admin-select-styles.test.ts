import { readFileSync } from 'node:fs';
import path from 'node:path';
import { describe, expect, it } from 'vitest';

const stylePath = path.join(process.cwd(), 'src/scss/style.scss');
const styleScss = readFileSync(stylePath, 'utf-8');

describe('admin select width styles', () => {
  it('limits width on native admin selects only, not public custom-select wrappers', () => {
    expect(styleScss).toMatch(/select\.zippio-select\s*\{[^}]*max-width:\s*200px;/);
    expect(styleScss).not.toMatch(/^\s*\.zippio-select\s*\{[^}]*max-width:\s*200px;/m);
  });
});