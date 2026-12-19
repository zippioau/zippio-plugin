const HEX_COLOR_PATTERN = /^#([0-9a-f]{3}|[0-9a-f]{6})$/i;

export function toColorPickerValue(color: string): string {
  const trimmed = color.trim();

  if (HEX_COLOR_PATTERN.test(trimmed)) {
    if (trimmed.length === 4) {
      const [, r, g, b] = trimmed;
      return `#${r}${r}${g}${g}${b}${b}`.toLowerCase();
    }

    return trimmed.toLowerCase();
  }

  return '#000000';
}

export function bindAppearanceColorPickers(root: ParentNode): () => void {
  const pickers = Array.from(root.querySelectorAll<HTMLInputElement>('.js-appearance-color-picker'));

  const syncPickerFromText = (picker: HTMLInputElement): void => {
    const targetPath = picker.getAttribute('data-appearance-color-target');
    if (!targetPath) {
      return;
    }

    const textInput = root.querySelector<HTMLInputElement>(
      `.js-appearance-control[data-appearance-field="${targetPath}"]`,
    );
    if (!textInput) {
      return;
    }

    picker.value = toColorPickerValue(textInput.value);
  };

  const handlePickerInput = (event: Event): void => {
    const picker = event.target;
    if (!(picker instanceof HTMLInputElement) || !picker.matches('.js-appearance-color-picker')) {
      return;
    }

    const targetPath = picker.getAttribute('data-appearance-color-target');
    if (!targetPath) {
      return;
    }

    const textInput = root.querySelector<HTMLInputElement>(
      `.js-appearance-control[data-appearance-field="${targetPath}"]`,
    );
    if (!textInput) {
      return;
    }

    textInput.value = picker.value;
    textInput.dispatchEvent(new Event('input', { bubbles: true }));
  };

  const handleTextInput = (event: Event): void => {
    const textInput = event.target;
    if (!(textInput instanceof HTMLInputElement) || !textInput.matches('.js-appearance-control')) {
      return;
    }

    const path = textInput.getAttribute('data-appearance-field');
    if (!path || textInput.getAttribute('data-appearance-field-type') !== 'color') {
      return;
    }

    const picker = root.querySelector<HTMLInputElement>(
      `.js-appearance-color-picker[data-appearance-color-target="${path}"]`,
    );
    if (!picker) {
      return;
    }

    picker.value = toColorPickerValue(textInput.value);
  };

  pickers.forEach(syncPickerFromText);
  root.addEventListener('input', handlePickerInput);
  root.addEventListener('input', handleTextInput);

  return () => {
    root.removeEventListener('input', handlePickerInput);
    root.removeEventListener('input', handleTextInput);
  };
}

export function syncAppearanceColorPickers(root: ParentNode): void {
  root.querySelectorAll<HTMLInputElement>('.js-appearance-color-picker').forEach((picker) => {
    const targetPath = picker.getAttribute('data-appearance-color-target');
    if (!targetPath) {
      return;
    }

    const textInput = root.querySelector<HTMLInputElement>(
      `.js-appearance-control[data-appearance-field="${targetPath}"]`,
    );
    if (!textInput) {
      return;
    }

    picker.value = toColorPickerValue(textInput.value);
  });
}
