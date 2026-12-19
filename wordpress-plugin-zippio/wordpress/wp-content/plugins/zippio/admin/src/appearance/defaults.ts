import type { FormAppearanceSettings } from './types';
import { getPresetSettings } from './presets';
import { DEFAULT_APPEARANCE_THEME } from './types';

export const FORM_APPEARANCE_DEFAULTS: FormAppearanceSettings = getPresetSettings(DEFAULT_APPEARANCE_THEME);