import { qs } from './dom';

const HIDDEN_CLASS = 'zippio-hidden';

let lastFocusedInput: HTMLInputElement | HTMLTextAreaElement | null = null;
let variableTagsFocusBound = false;
let variableFieldInputBound = false;

function bindCheckboxToggle(
  checkboxId: string,
  getContainer: (checkbox: HTMLInputElement) => HTMLElement | null,
): void {
  const checkbox = qs<HTMLInputElement>(`#${checkboxId}`);
  if (!checkbox) {
    return;
  }

  const toggle = (): void => {
    const container = getContainer(checkbox);
    if (!container) {
      return;
    }

    if (checkbox.checked) {
      container.classList.remove(HIDDEN_CLASS);
    } else {
      container.classList.add(HIDDEN_CLASS);
    }
  };

  toggle();
  checkbox.addEventListener('change', toggle);
}

export function initFormEditorToggles(): void {
  bindCheckboxToggle('email_enabled', () => qs<HTMLElement>('.js-email-settings'));
  bindCheckboxToggle('customer_email_enabled', () => qs<HTMLElement>('.js-customer-email-settings'));
  bindCheckboxToggle('servicem8_enabled', (checkbox) => {
    const table = checkbox.closest('table');
    return table?.nextElementSibling instanceof HTMLElement ? table.nextElementSibling : null;
  });
}

function bindVariableTag(tag: HTMLElement): void {
  tag.addEventListener('click', (event) => {
    event.preventDefault();
    event.stopPropagation();

    const variable = tag.getAttribute('data-variable');
    if (!variable || !lastFocusedInput) {
      return;
    }

    const cursorPosition = lastFocusedInput.selectionStart ?? lastFocusedInput.value.length;
    const currentValue = lastFocusedInput.value;
    const newValue = currentValue.substring(0, cursorPosition) + variable + currentValue.substring(cursorPosition);

    lastFocusedInput.value = newValue;

    const newCursorPos = cursorPosition + variable.length;
    lastFocusedInput.focus();
    lastFocusedInput.setSelectionRange(newCursorPos, newCursorPos);

    tag.style.transform = 'scale(0.95)';
    tag.style.backgroundColor = '#3b82f6';
    tag.style.color = 'white';

    window.setTimeout(() => {
      tag.style.transform = 'scale(1)';
      tag.style.backgroundColor = '';
      tag.style.color = '';
    }, 200);
  });

  tag.addEventListener('mousedown', (event) => {
    event.preventDefault();
  });
}

function bindStaticVariableTags(scope: ParentNode): void {
  scope.querySelectorAll<HTMLElement>('.js-available-variables kbd').forEach((kbd) => {
    if (kbd.dataset.zippioVariableBound === '1') {
      return;
    }

    const variable = kbd.textContent?.trim();
    if (!variable) {
      return;
    }

    kbd.dataset.zippioVariableBound = '1';
    kbd.setAttribute('data-variable', variable);
    kbd.classList.add('js-variable-tag', 'zippio-variable-tag');
    kbd.title = 'Click to insert into field';
    bindVariableTag(kbd);
  });
}

export function updateVariableTags(): void {
  const variablesSpans = document.querySelectorAll<HTMLElement>('.js-available-variables');
  const fields = document.querySelectorAll<HTMLElement>('.js-form-field');

  variablesSpans.forEach((element) => {
    element.replaceChildren();

    fields.forEach((field) => {
      const variableInput = field.querySelector<HTMLInputElement>('.js-field-variable');
      const variable = variableInput?.value.trim();

      if (!variable) {
        return;
      }

      const tag = document.createElement('span');
      tag.className = 'js-variable-tag zippio-variable-tag';
      tag.title = 'Click to insert into field';
      tag.setAttribute('data-variable', `[${variable}]`);
      tag.textContent = `[${variable}]`;
      bindVariableTag(tag);
      element.appendChild(tag);
    });
  });
}

function bindVariableTagFocusTracking(scope: ParentNode | null): void {
  if (variableTagsFocusBound) {
    return;
  }

  variableTagsFocusBound = true;
  const focusRoot = scope instanceof HTMLElement ? scope : document;

  focusRoot.addEventListener('focusin', (event) => {
    const target = event.target;
    if (target instanceof HTMLInputElement || target instanceof HTMLTextAreaElement) {
      lastFocusedInput = target;
    }
  });
}

export function initVariableTags(scope: ParentNode | null = null): void {
  const root = scope ?? document;

  bindVariableTagFocusTracking(scope);

  const hasFormBuilder = qs('.js-sortable-fields', root);
  if (hasFormBuilder) {
    if (!variableFieldInputBound) {
      variableFieldInputBound = true;
      document.body.addEventListener('input', (event) => {
        const target = event.target;
        if (target instanceof HTMLElement && target.matches('.js-field-variable')) {
          updateVariableTags();
        }
      });
    }

    updateVariableTags();
    return;
  }

  bindStaticVariableTags(root);
}
