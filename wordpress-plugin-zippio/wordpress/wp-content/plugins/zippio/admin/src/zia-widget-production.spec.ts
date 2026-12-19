import { existsSync, readFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { describe, expect, it } from 'vitest';

const pluginRoot = join(dirname(fileURLToPath(import.meta.url)), '..', '..');

function firstExistingPath(candidates: string[]): string | null {
  for (const candidate of candidates) {
    if (existsSync(candidate)) {
      return candidate;
    }
  }

  return null;
}

const themeManifestPath = firstExistingPath([
  '/themes/zippio/assets/zia-widget/manifest.json',
  join(pluginRoot, '../../../themes/zippio/assets/zia-widget/manifest.json'),
]);
const pluginManifestPath = firstExistingPath([
  join(pluginRoot, 'wp/assets/zia-widget/manifest.json'),
]);

function resolveEntryKey(manifest: Record<string, unknown>): string | null {
  const direct = manifest['src/main.ts'];
  if (direct && typeof direct === 'object' && direct !== null) {
    return 'src/main.ts';
  }

  const entries = Object.entries(manifest).filter(
    ([, value]) => typeof value === 'object' && value !== null && (value as { isEntry?: boolean }).isEntry,
  );

  return entries.length === 1 ? entries[0][0] : null;
}

describe('Zia widget production bundle', () => {
  it('loads the theme manifest entry that enqueue expects', () => {
    if (themeManifestPath === null) {
      expect.fail('Missing theme manifest; run make plugin-assets-build.');
    }

    const manifest = JSON.parse(readFileSync(themeManifestPath, 'utf8')) as Record<string, unknown>;
    const entryKey = resolveEntryKey(manifest);
    expect(entryKey).toBe('src/main.ts');

    const entry = manifest[entryKey!] as { file?: string; css?: string[] };
    const baseDir = dirname(themeManifestPath);
    expect(existsSync(join(baseDir, entry.file!))).toBe(true);
    for (const cssFile of entry.css ?? []) {
      expect(existsSync(join(baseDir, cssFile))).toBe(true);
    }

    const js = readFileSync(join(baseDir, entry.file!), 'utf8');
    expect(js).not.toMatch(/"\/assets\/jazzy/);
    expect(js).toMatch(/assets\/jazzy/);
    expect(js).toContain('zippio-zia-composer__attach');
    expect(js).toContain('zippio-zia-waitlist');
    expect(js).toContain('zippio-zia-quote');
    expect(js).toContain('zippio_zia_visitor_token');
    expect(js).toContain('visitor_token');
    expect(js).toMatch(/searchParams\.set\([^)]*visitor_token/);
  });

  it('includes plugin zia-widget manifest and photo asset', () => {
    if (pluginManifestPath === null) {
      expect.fail('Missing plugin zia-widget manifest; run make plugin-assets-build.');
    }

    const manifest = JSON.parse(readFileSync(pluginManifestPath, 'utf8')) as Record<string, unknown>;
    const entryKey = resolveEntryKey(manifest);
    expect(entryKey).toBe('src/main.ts');

    const baseDir = dirname(pluginManifestPath);
    const photo = Object.values(manifest).find(
      (item) =>
        typeof item === 'object'
        && item !== null
        && typeof (item as { file?: string }).file === 'string'
        && (item as { file: string }).file.endsWith('.webp'),
    ) as { file: string } | undefined;

    expect(photo?.file).toBeTruthy();
    expect(existsSync(join(baseDir, photo!.file))).toBe(true);

    const entry = manifest[entryKey!] as { file?: string };
    const js = readFileSync(join(baseDir, entry.file!), 'utf8');
    expect(js).toContain('zippio_zia_visitor_token');
    expect(js).toMatch(/searchParams\.set\([^)]*visitor_token/);
  });
});