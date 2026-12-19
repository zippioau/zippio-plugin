import { readFileSync } from 'node:fs';
import path from 'node:path';
import { describe, expect, it } from 'vitest';

const stylePath = path.join(process.cwd(), 'src/scss/style.scss');
const styleScss = readFileSync(stylePath, 'utf-8');

describe('drag handle layout styles', () => {
  it('uses flexbox on the form field container for handle and content alignment', () => {
    expect(styleScss).toMatch(/\.zippio-form-field\s*\{[^}]*display:\s*flex;/);
    expect(styleScss).toMatch(/\.zippio-form-field\s*\{[^}]*align-items:\s*flex-start;/);
    expect(styleScss).toMatch(/\.zippio-form-field\s*\{[^}]*gap:\s*8px;/);
  });

  it('styles the drag handle with grab cursor and no touch scrolling', () => {
    expect(styleScss).toMatch(/\.zippio-form-field__drag-handle\s*\{[^}]*cursor:\s*grab;/);
    expect(styleScss).toMatch(/\.zippio-form-field__drag-handle\s*\{[^}]*touch-action:\s*none;/);
    expect(styleScss).toMatch(
      /\.zippio-form-field__drag-handle\s*\{[\s\S]*?&:active\s*\{[^}]*cursor:\s*grabbing;/,
    );
  });

  it('lets the content wrapper fill remaining horizontal space', () => {
    expect(styleScss).toMatch(/\.zippio-form-field__content\s*\{[^}]*flex:\s*1;/);
    expect(styleScss).toMatch(/\.zippio-form-field__content\s*\{[^}]*min-width:\s*0;/);
  });
});
