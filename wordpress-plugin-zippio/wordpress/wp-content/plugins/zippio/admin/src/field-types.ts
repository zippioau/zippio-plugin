/**
 * Form field type constants and types for the admin form editor.
 *
 * Source of truth: ../../schema/field-types.json
 * PHP and TS constants are generated via `make plugin-schema-codegen`.
 */
import { fieldTypesSchema } from './generated/field-types-schema';

export const FIELD_TYPES = fieldTypesSchema.groups.validFieldTypes;
export type FieldType = (typeof FIELD_TYPES)[number];

export const VARIABLE_REQUIRED_TYPES = fieldTypesSchema.groups.variableRequiredTypes;
export const PLACEHOLDER_TYPES = fieldTypesSchema.groups.placeholderTypes;

export const DEFAULT_MAX_FILES = fieldTypesSchema.defaults.max_files;

export const FIELD_TYPE_LABELS = Object.fromEntries(
  Object.entries(fieldTypesSchema.fieldTypes).map(([type, definition]) => [type, definition.label]),
) as Record<FieldType, string>;

export function fieldHasProperty(type: string, property: string): boolean {
  const definition = fieldTypesSchema.fieldTypes[type as FieldType];
  return definition?.properties.includes(property) ?? false;
}

export interface FieldOption {
  value: string;
  note: string;
  enabled_days?: number[];
}

export interface BaseFormField {
  type: FieldType;
}

export interface EditorFormField extends BaseFormField {
  type: 'editor';
  content?: string;
}

export interface InputFormField extends BaseFormField {
  type: Exclude<FieldType, 'editor'>;
  label?: string;
  variable?: string;
  placeholder?: string;
  is_required?: boolean | string | number;
  is_show_note?: boolean | string;
  enabled_days?: number[];
  no_same_day?: boolean | string | number;
  options?: FieldOption[];
  minimum_notice_hours?: number;
  date_variable?: string;
  max_files?: number;
  phone_country?: string;
  time_format?: '12' | '24';
}

export type FormField = EditorFormField | InputFormField;
