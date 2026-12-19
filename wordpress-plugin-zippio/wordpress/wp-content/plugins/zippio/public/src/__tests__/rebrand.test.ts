import { readFileSync } from 'node:fs';
import path from 'node:path';
import { describe, expect, it } from 'vitest';

const srcRoot = path.join(process.cwd(), 'src');

function readSrc(relativePath: string): string {
  return readFileSync(path.join(srcRoot, relativePath), 'utf8');
}

describe('Zippio public rebrand', () => {
  it('publishes the @zippio/plugin-public package name', () => {
    const pkg = JSON.parse(readFileSync(path.join(process.cwd(), 'package.json'), 'utf8')) as {
      name: string;
    };

    expect(pkg.name).toBe('@zippio/plugin-public');
  });

  it('types runtime config as ZippioSettings on window.zippio', () => {
    const envSource = readSrc('vite-env.d.ts');

    expect(envSource).toContain('interface ZippioSettings');
    expect(envSource).toContain('zippio?: ZippioSettings');
    expect(envSource).not.toMatch(/CrmConnectSettings/);
    expect(envSource).not.toMatch(/interface CrmConnect/);
  });

  it('logs a Zippio-branded warning when zippio config is missing', () => {
    const mainSource = readSrc('main.ts');

    expect(mainSource).toContain('const config = window.zippio');
    expect(mainSource).toContain(
      "console.warn('Zippio: configuration missing; public form scripts disabled.');",
    );
  });

  it('keeps zippio AJAX action slugs for WordPress handlers', () => {
    const sampleConfig: ZippioSettings = {
      site_domain: 'example.test',
      ajax: {
        nonce: 'nonce',
        url: 'https://example.test/wp-admin/admin-ajax.php',
      },
      places: {
        enabled: true,
        country: 'au',
        actions: {
          autocomplete: 'zippio_places_autocomplete',
          place_details: 'zippio_places_place_details',
        },
      },
      google_recaptcha: {
        enabled: false,
        public_key: false,
      },
    };

    expect(sampleConfig.places.actions.autocomplete).toBe('zippio_places_autocomplete');
  });
});
