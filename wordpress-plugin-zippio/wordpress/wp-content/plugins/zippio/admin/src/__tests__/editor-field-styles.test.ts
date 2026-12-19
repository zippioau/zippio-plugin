import { readFileSync } from 'node:fs';
import path from 'node:path';
import { describe, expect, it } from 'vitest';

const stylePath = path.join(process.cwd(), 'src/scss/style.scss');
const styleScss = readFileSync(stylePath, 'utf-8');

describe('editor field layout styles', () => {
  it('defines --full modifier with 100% width at the desktop breakpoint', () => {
    expect(styleScss).toMatch(
      /\.zippio-form-field__group\s*\{[\s\S]*?&--full\s*\{[\s\S]*?@media\s*\(min-width:\s*768px\)\s*\{[\s\S]*?width:\s*100%;/,
    );
  });

  it('keeps default field groups constrained to 200px on desktop', () => {
    expect(styleScss).toMatch(
      /\.zippio-form-field__group\s*\{[\s\S]*?@media\s*\(min-width:\s*768px\)\s*\{[\s\S]*?width:\s*200px;/,
    );
  });

  it('sets editor container and wp-editor-wrap to full width inside --full group', () => {
    expect(styleScss).toContain('.zippio-form-field__group--full .js-editor-container');
    expect(styleScss).toContain('.zippio-form-field__group--full .wp-editor-wrap');

    const editorContainerRule = styleScss.match(
      /\.zippio-form-field__group--full \.js-editor-container,\s*\n\.zippio-form-field__group--full \.wp-editor-wrap\s*\{([^}]+)\}/,
    );

    expect(editorContainerRule?.[1]).toContain('width: 100%');
    expect(editorContainerRule?.[1]).toContain('max-width: 100%');
  });

  it('sets the editor textarea to full width', () => {
    expect(styleScss).toMatch(/\.zippio-form-field__editor\s*\{[^}]*width:\s*100%;/);
  });
});
