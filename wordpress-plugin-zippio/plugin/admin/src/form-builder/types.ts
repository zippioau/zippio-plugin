import type { FieldOption as BaseFieldOption } from '../field-types';

export type { FieldOption as BaseFieldOption, FormField } from '../field-types';

export interface SavedFieldOption extends BaseFieldOption {
  label?: string;
}

export interface SavedFieldData {
  type: string;
  label?: string;
  variable?: string;
  placeholder?: string;
  is_required?: boolean | string | number;
  is_show_note?: boolean | string;
  enabled_days?: number[];
  options?: SavedFieldOption[];
  content?: string;
  max_files?: number;
}

declare global {
  const availableFieldTypes: Record<string, string>;
  const zippioFormData: { fields: SavedFieldData[] } | undefined;
}

export {};
