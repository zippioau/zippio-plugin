import { qs } from '../dom';
import type { SavedFieldData } from '../form-builder/types';

declare global {
  const zippioAppearance:
    | {
        formFields?: SavedFieldData[];
      }
    | undefined;
}

export const PREVIEW_FORM_FIELDS_CHANGED_EVENT = 'zippio:form-fields-changed';

export function notifyPreviewFormFieldsChanged(): void {
  document.dispatchEvent(new CustomEvent(PREVIEW_FORM_FIELDS_CHANGED_EVENT));
}

function parseFieldsJson(value: string): SavedFieldData[] | null | undefined {
  const trimmed = value.trim();
  if (trimmed === '') {
    return undefined;
  }

  try {
    const parsed: unknown = JSON.parse(trimmed);
    if (!Array.isArray(parsed)) {
      return null;
    }

    return parsed.length > 0 ? (parsed as SavedFieldData[]) : null;
  } catch {
    return null;
  }
}

export function resolvePreviewFormFields(root: ParentNode = document): SavedFieldData[] | null {
  const appearancePanel = qs('#zippio-appearance-panel', root);
  const hostForm = appearancePanel?.closest('form') ?? qs<HTMLFormElement>('form', root);

  const fieldsInput = hostForm?.querySelector<HTMLInputElement>('input[name="fields"]');
  if (fieldsInput) {
    const fromInput = parseFieldsJson(fieldsInput.value);
    if (fromInput !== undefined) {
      return fromInput;
    }
  }

  if (
    typeof zippioAppearance !== 'undefined'
    && Array.isArray(zippioAppearance.formFields)
    && zippioAppearance.formFields.length > 0
  ) {
    return zippioAppearance.formFields;
  }

  if (
    typeof zippioFormData !== 'undefined'
    && Array.isArray(zippioFormData.fields)
    && zippioFormData.fields.length > 0
  ) {
    return zippioFormData.fields;
  }

  return null;
}