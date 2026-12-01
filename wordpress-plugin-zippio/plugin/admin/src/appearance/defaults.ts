import type { FormAppearanceSettings } from './types';
import { MINIMAL_PRESET } from './presets';

export const FORM_APPEARANCE_DEFAULTS: FormAppearanceSettings = {
  theme: 'minimal',
  ...MINIMAL_PRESET,
};
