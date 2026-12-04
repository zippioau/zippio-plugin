import { qsa } from '../dom';
import { BOX_SPACING_SIDES, marginForAlignment } from './box-spacing';
import type { AppearanceAlignment, FormAppearanceSettings } from './types';

export const APPEARANCE_CONTROL_SELECTOR = '.js-appearance-control';
export const APPEARANCE_FIELD_ATTR = 'data-appearance-field';
export const APPEARANCE_FIELD_TYPE_ATTR = 'data-appearance-field-type';

type MutableRecord = Record<string, unknown>;
type ControlValue = string | boolean;

export function cloneAppearanceSettings(settings: FormAppearanceSettings): FormAppearanceSettings {
  return JSON.parse(JSON.stringify(settings)) as FormAppearanceSettings;
}

export function getValueAtPath(obj: MutableRecord, path: string): unknown {
  const parts = path.split('.');
  let current: unknown = obj;

  for (const part of parts) {
    if (current === null || current === undefined || typeof current !== 'object') {
      return undefined;
    }
    current = (current as MutableRecord)[part];
  }

  return current;
}

export function setValueAtPath(obj: MutableRecord, path: string, value: ControlValue): void {
  const parts = path.split('.');
  let current = obj;

  for (let index = 0; index < parts.length - 1; index += 1) {
    const part = parts[index];
    const next = current[part];

    if (typeof next !== 'object' || next === null) {
      current[part] = {};
    }

    current = current[part] as MutableRecord;
  }

  current[parts[parts.length - 1]] = value;
}

function isBooleanControl(element: HTMLElement): boolean {
  return element.getAttribute(APPEARANCE_FIELD_TYPE_ATTR) === 'boolean';
}

export function readControlValue(element: HTMLElement): ControlValue {
  if (element instanceof HTMLInputElement && isBooleanControl(element)) {
    return element.checked;
  }

  if (
    element instanceof HTMLInputElement ||
    element instanceof HTMLTextAreaElement ||
    element instanceof HTMLSelectElement
  ) {
    return element.value;
  }

  return element.textContent ?? '';
}

export function writeControlValue(element: HTMLElement, value: ControlValue): void {
  if (element instanceof HTMLInputElement && isBooleanControl(element)) {
    element.checked = value === true || value === 'true' || value === '1';
    return;
  }

  if (
    element instanceof HTMLInputElement ||
    element instanceof HTMLTextAreaElement ||
    element instanceof HTMLSelectElement
  ) {
    element.value = String(value);
  }
}

export function readAppearanceControls(
  root: ParentNode,
  settings: FormAppearanceSettings,
): FormAppearanceSettings {
  const updated = cloneAppearanceSettings(settings);

  qsa<HTMLElement>(`${APPEARANCE_CONTROL_SELECTOR}[${APPEARANCE_FIELD_ATTR}]`, root).forEach((control) => {
    const path = control.getAttribute(APPEARANCE_FIELD_ATTR);
    if (!path) {
      return;
    }

    setValueAtPath(updated as unknown as MutableRecord, path, readControlValue(control));
  });

  return updated;
}

export function writeAppearanceControls(root: ParentNode, settings: FormAppearanceSettings): void {
  qsa<HTMLElement>(`${APPEARANCE_CONTROL_SELECTOR}[${APPEARANCE_FIELD_ATTR}]`, root).forEach((control) => {
    const path = control.getAttribute(APPEARANCE_FIELD_ATTR);
    if (!path) {
      return;
    }

    const value = getValueAtPath(settings as unknown as MutableRecord, path);
    if (value !== undefined && value !== null) {
      writeControlValue(control, value as ControlValue);
    }
  });

}

export function serializeAppearanceInput(
  hiddenInput: HTMLInputElement,
  settings: FormAppearanceSettings,
): void {
  hiddenInput.value = JSON.stringify(settings);
}

export function parseAppearanceInput(hiddenInput: HTMLInputElement): FormAppearanceSettings | null {
  if (hiddenInput.value.trim() === '') {
    return null;
  }

  try {
    return JSON.parse(hiddenInput.value) as FormAppearanceSettings;
  } catch {
    return null;
  }
}

export interface AppearanceControlBindings {
  getSettings: () => FormAppearanceSettings;
  setSettings: (settings: FormAppearanceSettings) => void;
  syncToInput: () => void;
  onSettingsChange?: (previous: FormAppearanceSettings, next: FormAppearanceSettings) => void;
}

function controlValuesEqual(left: unknown, right: ControlValue): boolean {
  if (left === right) {
    return true;
  }

  return typeof left === typeof right && String(left) === String(right);
}

function isPresetTheme(theme: FormAppearanceSettings['theme']): boolean {
  return theme === 'minimal' || theme === 'modern' || theme === 'classic';
}

export function applyControlChange(
  settings: FormAppearanceSettings,
  path: string,
  value: ControlValue,
): FormAppearanceSettings {
  const previousValue = getValueAtPath(settings as unknown as MutableRecord, path);
  if (controlValuesEqual(previousValue, value)) {
    return settings;
  }

  const updated = cloneAppearanceSettings(settings);
  setValueAtPath(updated as unknown as MutableRecord, path, value);

  if (path === 'general.alignment' && typeof value === 'string') {
    const alignment = value as AppearanceAlignment;
    if (alignment === 'left' || alignment === 'center' || alignment === 'right') {
      updated.general.margin = marginForAlignment(alignment);
    }
  }

  if (isPresetTheme(updated.theme)) {
    updated.theme = 'custom';
  }

  return updated;
}

export function bindAppearanceControls(
  root: ParentNode,
  bindings: AppearanceControlBindings,
): () => void {
  const handleControlEvent = (event: Event): void => {
    const target = event.target;
    if (!(target instanceof HTMLElement) || !target.matches(APPEARANCE_CONTROL_SELECTOR)) {
      return;
    }

    const path = target.getAttribute(APPEARANCE_FIELD_ATTR);
    if (!path) {
      return;
    }

    const previousSettings = bindings.getSettings();
    const nextSettings = applyControlChange(
      previousSettings,
      path,
      readControlValue(target),
    );

    bindings.setSettings(nextSettings);
    bindings.onSettingsChange?.(previousSettings, nextSettings);

    if (path === 'general.alignment') {
      const margin = nextSettings.general.margin;
      BOX_SPACING_SIDES.forEach((side) => {
        const marginControl = root.querySelector<HTMLElement>(
          `${APPEARANCE_CONTROL_SELECTOR}[${APPEARANCE_FIELD_ATTR}="general.margin.${side}"]`,
        );
        if (marginControl) {
          writeControlValue(marginControl, margin[side]);
        }
      });
    }

    bindings.syncToInput();
  };

  root.addEventListener('input', handleControlEvent);
  root.addEventListener('change', handleControlEvent);

  return () => {
    root.removeEventListener('input', handleControlEvent);
    root.removeEventListener('change', handleControlEvent);
  };
}
