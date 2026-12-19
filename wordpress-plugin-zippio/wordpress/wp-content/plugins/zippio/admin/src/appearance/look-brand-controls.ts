import { normalizeBrandHex, readableText } from './brand';
import { mergeAppearanceSettings } from './calendar-colors';
import { cloneAppearanceSettings } from './controls';
import { DEFAULT_APPEARANCE_CALENDAR } from './types';
import {
  applyBrandToAppearanceTokens,
  applyPresetSettings,
  isPresetAppearanceTheme,
} from './presets';
import type { AppearanceTheme, FormAppearanceSettings, PresetAppearanceTheme } from './types';
import { DEFAULT_BRAND_COLOR } from './types';
import { toColorPickerValue } from './color-controls';
import type { AppearanceControlBindings } from './controls';

export function resolveEffectiveBrandColor(settings: FormAppearanceSettings): string {
  return normalizeBrandHex(settings.brandColor ?? '') ?? DEFAULT_BRAND_COLOR;
}

function preserveContainerChrome(settings: FormAppearanceSettings): Pick<
  FormAppearanceSettings['styles'],
  | 'backgroundColor'
  | 'borderRadius'
  | 'frameBorderColor'
  | 'frameBorderWidth'
  | 'frameBorderTop'
  | 'frameBorderRight'
  | 'frameBorderBottom'
  | 'frameBorderLeft'
> {
  const { styles } = settings;
  return {
    backgroundColor: styles.backgroundColor,
    borderRadius: styles.borderRadius,
    frameBorderColor: styles.frameBorderColor,
    frameBorderWidth: styles.frameBorderWidth,
    frameBorderTop: styles.frameBorderTop,
    frameBorderRight: styles.frameBorderRight,
    frameBorderBottom: styles.frameBorderBottom,
    frameBorderLeft: styles.frameBorderLeft,
  };
}

export function selectAppearanceLook(
  settings: FormAppearanceSettings,
  theme: AppearanceTheme,
): FormAppearanceSettings {
  if (theme === 'custom') {
    return {
      ...settings,
      theme: 'custom',
    };
  }

  const containerChrome = preserveContainerChrome(settings);
  const brandColor = settings.brandColor
    ? resolveEffectiveBrandColor(settings)
    : DEFAULT_BRAND_COLOR;

  const preset = applyPresetSettings(theme as PresetAppearanceTheme, brandColor);

  return {
    ...preset,
    styles: {
      ...preset.styles,
      ...containerChrome,
    },
  };
}

export function setAppearanceBrandColor(
  settings: FormAppearanceSettings,
  rawHex: string,
): FormAppearanceSettings | null {
  const normalized = normalizeBrandHex(rawHex);
  if (normalized === null) {
    return null;
  }

  const updated = cloneAppearanceSettings(settings);
  if (settings.theme === 'custom') {
    updated.brandColor = normalized;
    updated.calendar = {
      ...DEFAULT_APPEARANCE_CALENDAR,
      ...(updated.calendar ?? {}),
      selectedDayBackground: normalized,
      selectedDayColor: readableText(normalized),
    };
    return updated;
  }

  const withBrand = applyBrandToAppearanceTokens(mergeAppearanceSettings(updated), normalized);

  return {
    ...withBrand,
    theme: settings.theme,
    brandColor: normalized,
  };
}

export function syncLookBrandControls(
  root: ParentNode,
  settings: FormAppearanceSettings,
): void {
  const brandHex = settings.brandColor ?? '';

  root.querySelectorAll<HTMLButtonElement>('.js-appearance-look').forEach((button) => {
    const look = button.getAttribute('data-appearance-look');
    const pressed = look === settings.theme;
    button.setAttribute('aria-pressed', pressed ? 'true' : 'false');
    button.classList.toggle('zippio-appearance__look--active', pressed);
  });

  const picker = root.querySelector<HTMLInputElement>('.js-appearance-brand-picker');
  if (picker) {
    picker.value = toColorPickerValue(brandHex || DEFAULT_BRAND_COLOR);
  }

  const hexInput = root.querySelector<HTMLInputElement>('.js-appearance-brand-hex');
  if (hexInput) {
    hexInput.value = brandHex;
  }

  root.querySelectorAll<HTMLButtonElement>('.js-appearance-brand-swatch').forEach((swatch) => {
    const swatchHex = swatch.getAttribute('data-brand-hex') ?? '';
    const pressed = isBrandSwatchSelected(swatchHex, settings.brandColor);
    swatch.setAttribute('aria-pressed', pressed ? 'true' : 'false');
  });
}

export function bindLookBrandControls(
  root: ParentNode,
  bindings: AppearanceControlBindings & {
    refreshChrome: () => void;
  },
): () => void {
  const applySettings = (next: FormAppearanceSettings): void => {
    bindings.setSettings(next);
    bindings.syncToInput();
    bindings.refreshChrome();
  };

  const handleLookClick = (event: Event): void => {
    const target = event.target;
    if (!(target instanceof HTMLElement)) {
      return;
    }
    const button = target.closest<HTMLButtonElement>('.js-appearance-look');
    if (!button || !root.contains(button)) {
      return;
    }

    const look = button.getAttribute('data-appearance-look');
    if (!look || look === bindings.getSettings().theme) {
      return;
    }
    if (look !== 'custom' && !isValidPresetLook(look)) {
      return;
    }

    applySettings(selectAppearanceLook(bindings.getSettings(), look as AppearanceTheme));
  };

  const handleBrandPickerInput = (event: Event): void => {
    const target = event.target;
    if (!(target instanceof HTMLInputElement) || !target.matches('.js-appearance-brand-picker')) {
      return;
    }

    const next = setAppearanceBrandColor(bindings.getSettings(), target.value);
    if (next) {
      applySettings(next);
    }
  };

  const handleBrandHexInput = (event: Event): void => {
    const target = event.target;
    if (!(target instanceof HTMLInputElement) || !target.matches('.js-appearance-brand-hex')) {
      return;
    }

    if (event.type === 'input') {
      return;
    }

    const next = setAppearanceBrandColor(bindings.getSettings(), target.value);
    if (next) {
      applySettings(next);
    } else {
      syncLookBrandControls(root, bindings.getSettings());
    }
  };

  const handleBrandChipClick = (event: Event): void => {
    const target = event.target;
    if (!(target instanceof HTMLElement)) {
      return;
    }
    const chip = target.closest<HTMLButtonElement>(
      '.js-appearance-brand-swatch, .js-appearance-palette-chip',
    );
    if (!chip || !root.contains(chip)) {
      return;
    }

    const hex = chip.getAttribute('data-brand-hex');
    if (!hex) {
      return;
    }

    const next = setAppearanceBrandColor(bindings.getSettings(), hex);
    if (next) {
      applySettings(next);
    }
  };

  root.addEventListener('click', handleLookClick);
  root.addEventListener('click', handleBrandChipClick);
  root.addEventListener('input', handleBrandPickerInput);
  root.addEventListener('change', handleBrandHexInput);

  return () => {
    root.removeEventListener('click', handleLookClick);
    root.removeEventListener('click', handleBrandChipClick);
    root.removeEventListener('input', handleBrandPickerInput);
    root.removeEventListener('change', handleBrandHexInput);
  };
}

export function isBrandSwatchSelected(swatchHex: string, brandColor: string | undefined): boolean {
  const normalizedSwatch = normalizeBrandHex(swatchHex);
  const normalizedBrand = normalizeBrandHex(brandColor ?? '');
  if (normalizedSwatch === null || normalizedBrand === null) {
    return false;
  }
  return normalizedSwatch === normalizedBrand;
}

export function isValidPresetLook(value: string): value is PresetAppearanceTheme {
  return isPresetAppearanceTheme(value);
}