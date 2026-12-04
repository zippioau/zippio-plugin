type FontPresetEntry = {
  fontFamily?: string;
  slug?: string;
};

function readTypographyFontFamily(typography: unknown): string {
  if (typeof typography === 'string') {
    return typography.trim();
  }

  if (typography !== null && typeof typography === 'object' && 'fontFamily' in typography) {
    const value = (typography as { fontFamily?: unknown }).fontFamily;
    if (typeof value === 'string') {
      return value.trim();
    }
  }

  return '';
}

function flattenFontPresetEntries(fontPresets: unknown): FontPresetEntry[] {
  if (fontPresets === null || typeof fontPresets !== 'object') {
    return [];
  }

  if (Array.isArray(fontPresets)) {
    return fontPresets as FontPresetEntry[];
  }

  const keyed = fontPresets as Record<string, unknown>;
  if (!('theme' in keyed) && !('custom' in keyed) && !('default' in keyed)) {
    return [];
  }

  const merged: FontPresetEntry[] = [];
  for (const origin of ['theme', 'custom'] as const) {
    const bucket = keyed[origin];
    if (Array.isArray(bucket)) {
      merged.push(...(bucket as FontPresetEntry[]));
    }
  }
  return merged;
}

function fontFamilyFromPresetSlug(fontPresets: unknown, slug: string): string {
  for (const entry of flattenFontPresetEntries(fontPresets)) {
    if (entry.slug?.toLowerCase() !== slug.toLowerCase()) {
      continue;
    }

    const family = entry.fontFamily?.trim() ?? '';
    if (family !== '' && !/^var\(/i.test(family)) {
      return family;
    }
  }

  return '';
}

export function resolveThemeFontFamily(
  typography: unknown,
  fontPresets: unknown = null,
): string {
  let raw = readTypographyFontFamily(typography);
  if (raw === '') {
    return '';
  }

  const presetVar = /^var\(\s*--wp--preset--font-family--([a-z0-9-]+)\s*\)$/i.exec(raw);
  if (presetVar) {
    raw = fontFamilyFromPresetSlug(fontPresets, presetVar[1]);
    if (raw === '') {
      return '';
    }
  }

  if (/^var\(/i.test(raw.trim())) {
    return '';
  }

  return raw.trim();
}

export function previewContainerFontFamily(
  settings: { theme: string; styles: { fontFamily: string } },
  themeFontFamily: string,
): string | undefined {
  if (settings.theme === 'custom') {
    return settings.styles.fontFamily;
  }

  if (themeFontFamily.trim() === '') {
    return undefined;
  }

  return themeFontFamily;
}