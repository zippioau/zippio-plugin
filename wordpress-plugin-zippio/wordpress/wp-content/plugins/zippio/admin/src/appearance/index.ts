import { qs } from '../dom';
import { initTabs } from '../tabs';
import { applyAppearanceGeneratedCss, applyAppearanceStyles } from './apply-styles';
import {
  bindAppearanceControls,
  parseAppearanceInput,
  readAppearanceControls,
  serializeAppearanceInput,
  writeAppearanceControls,
} from './controls';
import { bindAppearanceColorPickers, syncAppearanceColorPickers } from './color-controls';
import { bindLookBrandControls, syncLookBrandControls } from './look-brand-controls';
import { mergeAppearanceSettings } from './calendar-colors';
import { FORM_APPEARANCE_DEFAULTS } from './defaults';
import { resetAppearanceToDefault } from './presets';
import { createPreviewMarkup } from './preview-markup';
import {
  PREVIEW_FORM_FIELDS_CHANGED_EVENT,
  resolvePreviewFormFields,
} from './preview-fields';
import { initAppearancePreviewWidgets } from './preview-widgets';
import { applyAppearanceCustomCss } from './scope-custom-css';
import { generateCss } from './preview-styles';
import type { FormAppearanceSettings } from './types';

export {
  APPEARANCE_ALIGNMENTS,
  APPEARANCE_BORDER_STYLES,
  APPEARANCE_TEXT_TRANSFORMS,
  APPEARANCE_THEMES,
  DEFAULT_APPEARANCE_THEME,
  isCustomAppearanceSettings,
  isPresetAppearanceSettings,
} from './types';

export type {
  AppearanceAlignment,
  AppearanceBorderStyle,
  AppearanceButtonState,
  AppearanceButtons,
  AppearanceFields,
  AppearanceGeneral,
  AppearanceMessageStyle,
  AppearanceMessages,
  AppearanceSettingsBase,
  AppearanceStyles,
  AppearanceTextTransform,
  AppearanceTheme,
  CustomAppearanceSettings,
  FormAppearanceSettings,
  PresetAppearanceSettings,
  PresetAppearanceTheme,
} from './types';

export { FORM_APPEARANCE_DEFAULTS } from './defaults';

export {
  APPEARANCE_PRESETS,
  APPEARANCE_THEME_LABELS,
  CLASSIC_PRESET,
  MINIMAL_PRESET,
  MODERN_PRESET,
  applyBrandToAppearanceTokens,
  applyPresetSettings,
  getAppearanceThemeLabel,
  getPresetSettings,
  isPresetAppearanceTheme,
  resetAppearanceToDefault,
} from './presets';

export {
  applyBrandToPreset,
  brandFocusRing,
  darkenBrandHex,
  normalizeBrandHex,
  readableText,
} from './brand';

export { DEFAULT_BRAND_COLOR } from './types';
export { BRAND_SWATCHES } from './brand-swatches';
export {
  bindLookBrandControls,
  isBrandSwatchSelected,
  resolveEffectiveBrandColor,
  selectAppearanceLook,
  setAppearanceBrandColor,
  syncLookBrandControls,
} from './look-brand-controls';

export { bindAppearanceColorPickers, syncAppearanceColorPickers, toColorPickerValue } from './color-controls';

export {
  APPEARANCE_CONTROL_SELECTOR,
  APPEARANCE_FIELD_ATTR,
  applyControlChange,
  bindAppearanceControls,
  cloneAppearanceSettings,
  getValueAtPath,
  parseAppearanceInput,
  readAppearanceControls,
  readControlValue,
  serializeAppearanceInput,
  setValueAtPath,
  writeAppearanceControls,
  writeControlValue,
} from './controls';

export type { AppearanceControlBindings } from './controls';

export {
  APPEARANCE_GENERATED_CSS_STYLE_ID,
  applyAppearanceGeneratedCss,
  applyAppearanceStyles,
} from './apply-styles';
export { createPreviewMarkup } from './preview-markup';
export {
  PREVIEW_FORM_SELECTOR,
  generateCss,
  getThemeClassName,
  settingsToCssVars,
} from './preview-styles';

export {
  APPEARANCE_CUSTOM_CSS_STYLE_ID,
  applyAppearanceCustomCss,
  scopeCustomCss,
  scopeSelectorList,
  scopeSelectorPart,
} from './scope-custom-css';

const PREVIEW_REFRESH_DEBOUNCE_MS = 150;

function resolveInitialSettings(hiddenInput: HTMLInputElement): FormAppearanceSettings {
  const fromInput = parseAppearanceInput(hiddenInput);
  if (fromInput) {
    return mergeAppearanceSettings(fromInput);
  }

  if (typeof zippioAppearance !== 'undefined') {
    return mergeAppearanceSettings(zippioAppearance.appearance);
  }

  return FORM_APPEARANCE_DEFAULTS;
}

function debounce<T extends (...args: never[]) => void>(
  callback: T,
  delayMs: number,
): (...args: Parameters<T>) => void {
  let timeoutId: ReturnType<typeof setTimeout> | undefined;

  return (...args: Parameters<T>) => {
    if (timeoutId) {
      clearTimeout(timeoutId);
    }

    timeoutId = setTimeout(() => {
      callback(...args);
    }, delayMs);
  };
}

function initAppearancePreview(
  panel: HTMLElement,
  getSettings: () => FormAppearanceSettings,
  root: ParentNode,
): () => void {
  const previewRoot = qs('#zippio-appearance-preview', panel);
  const generatedCssField = qs<HTMLTextAreaElement>('.js-appearance-generated-css', panel);

  if (!previewRoot) {
    return () => {};
  }

  const renderPreviewStructure = (): HTMLElement | null => {
    previewRoot.innerHTML = createPreviewMarkup(resolvePreviewFormFields(root));
    return qs<HTMLElement>('.zippio-container', previewRoot);
  };

  previewRoot.addEventListener('keydown', (event) => {
    if (event.key === 'Enter' && event.target instanceof HTMLInputElement) {
      event.preventDefault();
    }
  });

  let previewContainer = renderPreviewStructure();
  if (!previewContainer) {
    return () => {};
  }

  const themeFontFamily =
    typeof zippioAppearance !== 'undefined' && typeof zippioAppearance.themeFontFamily === 'string'
      ? zippioAppearance.themeFontFamily
      : '';

  const refreshPreview = (): void => {
    if (!previewContainer || !previewRoot.contains(previewContainer)) {
      previewContainer = renderPreviewStructure();
      if (!previewContainer) {
        return;
      }
    }

    const currentSettings = getSettings();
    applyAppearanceStyles(previewContainer, currentSettings);
    applyAppearanceGeneratedCss(previewRoot, currentSettings, themeFontFamily);
    applyAppearanceCustomCss(previewRoot, currentSettings.customCss);

    if (generatedCssField) {
      generatedCssField.value = generateCss(currentSettings, undefined, themeFontFamily);
    }

    initAppearancePreviewWidgets(previewRoot);
  };

  const refreshPreviewStyles = debounce(refreshPreview, PREVIEW_REFRESH_DEBOUNCE_MS);

  const refreshPreviewStructure = (): void => {
    previewContainer = renderPreviewStructure();
    refreshPreview();
  };

  refreshPreview();

  document.addEventListener(PREVIEW_FORM_FIELDS_CHANGED_EVENT, refreshPreviewStructure);

  return refreshPreviewStyles;
}

export function initAppearanceTab(root: ParentNode = document): void {
  const panel = qs('#zippio-appearance-panel', root);
  if (!panel) {
    return;
  }

  const hiddenInput = qs<HTMLInputElement>('#zippio-appearance-input', panel);
  if (!hiddenInput) {
    return;
  }

  let settings = resolveInitialSettings(hiddenInput);
  const resetButton = qs<HTMLButtonElement>('.js-appearance-reset', panel);

  const schedulePreviewRefresh = initAppearancePreview(panel, () => settings, root);

  const refreshLookBrandChrome = (): void => {
    writeAppearanceControls(panel, settings);
    syncAppearanceColorPickers(panel);
    syncLookBrandControls(panel, settings);
  };

  const bindings = {
    getSettings: (): FormAppearanceSettings => settings,
    setSettings: (next: FormAppearanceSettings): void => {
      settings = next;
      schedulePreviewRefresh();
    },
    syncToInput: (): void => {
      serializeAppearanceInput(hiddenInput, settings);
    },
    refreshChrome: refreshLookBrandChrome,
    onSettingsChange: (
      _previous: FormAppearanceSettings,
      next: FormAppearanceSettings,
    ): void => {
      syncLookBrandControls(panel, next);
    },
  };

  writeAppearanceControls(panel, settings);
  syncAppearanceColorPickers(panel);
  syncLookBrandControls(panel, settings);
  bindings.syncToInput();

  initTabs('.zippio-appearance__sub-tabs', panel);
  bindAppearanceControls(panel, bindings);
  bindLookBrandControls(panel, bindings);
  bindAppearanceColorPickers(panel);

  resetButton?.addEventListener('click', () => {
    const baseline =
      typeof zippioAppearance !== 'undefined'
        ? zippioAppearance.globalDefaults
        : FORM_APPEARANCE_DEFAULTS;
    const next = resetAppearanceToDefault(baseline);
    writeAppearanceControls(panel, next);
    syncAppearanceColorPickers(panel);
    syncLookBrandControls(panel, next);
    bindings.setSettings(next);
    bindings.syncToInput();
  });

  const hostForm = panel.closest('form');
  hostForm?.addEventListener(
    'submit',
    () => {
      settings = readAppearanceControls(panel, settings);
      bindings.syncToInput();
    },
    true,
  );
}

declare global {
  const zippioAppearance:
    | {
        defaults: FormAppearanceSettings;
        globalDefaults: FormAppearanceSettings;
        appearance: FormAppearanceSettings;
        themePalette?: Array<{ color: string; name: string; slug: string }>;
        themeFontFamily?: string;
        context?: 'settings' | 'form';
        formFields?: import('../form-builder/types').SavedFieldData[];
      }
    | undefined;
}
