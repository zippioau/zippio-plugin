import { readFileSync } from 'node:fs';
import path from 'node:path';
import { describe, expect, it } from 'vitest';

import { createFormPreviewMarkup } from '../appearance/form-preview-markup';

const appearanceScss = readFileSync(path.join(process.cwd(), 'src/scss/_appearance.scss'), 'utf-8');

describe('appearance preview select width', () => {
  it('renders select fields with the public js-zippio-select hook', () => {
    const markup = createFormPreviewMarkup([
      {
        type: 'select',
        label: 'Service',
        variable: 'service',
        options: [{ value: 'Install' }],
      },
    ]);

    expect(markup).toContain('class="js-zippio-select"');
    expect(markup).not.toContain('class="js-zippio-select zippio-input"');
  });

  it('overrides wp-admin select max-width inside the preview container', () => {
    expect(appearanceScss).toMatch(
      /\.zippio-field__input > \.zippio-select\s*\{[^}]*max-width:\s*none;/,
    );
  });
});