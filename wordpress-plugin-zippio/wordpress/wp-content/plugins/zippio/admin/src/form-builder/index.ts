import Sortable from 'sortablejs';
import { createElementFromHTML, qs } from '../dom';
import { FIELD_TYPE_LABELS } from '../field-types';
import { initWordPressEditor } from './editor';
import { buildFieldHtml } from './render-field';
import { notifyPreviewFormFieldsChanged } from '../appearance/preview-fields';
import { initTimeOptionInputs, refreshTimeOptionInput, syncTimeFieldFormat } from './time-option-input';
import { buildTimeOptionValueControlsHtml } from './time-option-markup';
import { sortAllTimePickerOptions } from './sort-time-options';
import { updateFieldNumbers, updateFormFields } from './serialize-fields';
import type { SavedFieldData } from './types';
import './types';

export interface FormBuilderCallbacks {
  onFieldsChange?: () => void;
}

export interface FormBuilderContainer {
  root?: ParentNode;
  sortableFields?: HTMLElement | null;
  fieldsHiddenInput?: HTMLInputElement | null;
  fieldTypeSelect?: HTMLSelectElement | null;
}

export function initFormBuilder(container: FormBuilderContainer = {}, callbacks: FormBuilderCallbacks = {}): void {
  const root = container.root ?? document;
  if (root instanceof HTMLElement && root.dataset.zippioFormBuilderBound === '1') {
    return;
  }

  let fieldCounter = 1;
  const eventRoot: HTMLElement | Document = root instanceof HTMLElement ? root : document;

  const sortableFields =
    container.sortableFields !== undefined
      ? container.sortableFields
      : qs<HTMLElement>('.js-sortable-fields', root);
  const fieldsHiddenInput = container.fieldsHiddenInput ?? qs<HTMLInputElement>('input[name="fields"]', root);
  const fieldTypeSelect = container.fieldTypeSelect ?? qs<HTMLSelectElement>('#field-type-select', root);

  const syncFields = (): void => {
    updateFormFields(fieldsHiddenInput);
    callbacks.onFieldsChange?.();
    notifyPreviewFormFieldsChanged();
  };

  if (sortableFields) {
    Sortable.create(sortableFields, {
      handle: '.js-field-drag-handle',
      animation: 150,
      draggable: '.js-form-field',
      onUpdate: () => {
        syncFields();
        updateFieldNumbers();
      },
    });
  }

  qs('.js-add-field-btn', root)?.addEventListener('click', () => {
    const selectedType = fieldTypeSelect?.value;
    if (!selectedType) {
      alert('Please select a field type');
      return;
    }

    addFieldToForm(selectedType, {} as SavedFieldData, fieldCounter++);
    if (fieldTypeSelect) fieldTypeSelect.value = '';
    syncFields();
    updateFieldNumbers();
  });

  function restoreFormState(): void {
    if (typeof zippioFormData !== 'undefined') {
      const formData = zippioFormData;

      if (formData.fields && formData.fields.length > 0) {
        formData.fields.forEach((fieldData, index) => {
          addFieldToForm(fieldData.type, fieldData, index + 1);
          fieldCounter = Math.max(fieldCounter, index + 2);
        });
      }
    }
  }

  function addFieldToForm(type: string, savedData: SavedFieldData, number?: number): void {
    savedData = savedData || ({} as SavedFieldData);
    number = number || fieldCounter++;

    const html = buildFieldHtml(type, savedData, number, FIELD_TYPE_LABELS);
    const fieldEl = createElementFromHTML(html);
    sortableFields?.appendChild(fieldEl);

    if (type === 'editor') {
      initWordPressEditor('editor_field_' + number);
    }

    if (type === 'time') {
      initTimeOptionInputs(fieldEl);
    }
  }

  document.body.addEventListener('click', (e) => {
    const target = e.target as HTMLElement;

    const removeFieldBtn = target.closest('.js-remove-field');
    if (removeFieldBtn) {
      removeFieldBtn.closest('.js-form-field')?.remove();
      syncFields();
      updateFieldNumbers();
      return;
    }

    const addOptionBtn = target.closest('.js-add-option');
    if (addOptionBtn) {
      const field = addOptionBtn.closest<HTMLElement>('.js-form-field');
      if (!field) return;
      const fieldType = field.dataset.fieldType;
      const showNote = !!field.querySelector<HTMLInputElement>('.js-field-show-note')?.checked;

      let optionHtml = '';

      if (fieldType === 'time') {
        const weekdayLabels = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
        const timeFormat = field.querySelector<HTMLSelectElement>('.js-field-time-format')?.value === '24' ? '24' : '12';

        optionHtml =
          '<div class="js-option-item zippio-form-field__option">' +
          '<div class="zippio-form-field__option-row">' +
          buildTimeOptionValueControlsHtml(timeFormat) +
          `<input type="text" class="js-note-value zippio-form-field__option-input--note" placeholder="Note" style="${showNote ? '' : 'display: none;'}" />` +
          '<button type="button" class="js-remove-option button zippio-form-field__btn-remove">Remove</button>' +
          '</div>' +
          '<div class="zippio-form-field__option-days">' +
          '<span class="zippio-form-field__option-days-label">Available on:</span>' +
          '<div class="zippio-form-field__option-days-list">';

        weekdayLabels.forEach((dayLabel, dayIndex) => {
          const dayValue = dayIndex === 6 ? 0 : dayIndex + 1;
          optionHtml +=
            '<label class="zippio-form-field__day">' +
            `<span class="zippio-form-field__day-name">${dayLabel}</span>` +
            `<input type="checkbox" class="js-day-checkbox zippio-form-field__day-checkbox" value="${dayValue}" />` +
            '</label>';
        });

        optionHtml += '</div>' + '</div>' + '</div>';
      } else {
        optionHtml =
          '<div class="js-option-item zippio-form-field__option zippio-form-field__option--row">' +
          '<input type="text" class="js-option-value zippio-form-field__option-input--value" placeholder="Option" />' +
          `<input type="text" class="js-note-value zippio-form-field__option-input--value" placeholder="Note" style="${showNote ? '' : 'display: none;'}" />` +
          '<button type="button" class="js-remove-option button zippio-form-field__btn-remove">Remove</button>' +
          '</div>';
      }

      const optionsList = addOptionBtn.previousElementSibling as HTMLElement | null;
      const optionEl = createElementFromHTML(optionHtml);
      (optionsList ?? addOptionBtn.parentElement?.querySelector('.js-options-list'))?.appendChild(optionEl);
      if (fieldType === 'time') {
        const timeInput = optionEl.querySelector<HTMLInputElement>('.js-option-time-clock');
        if (timeInput) {
          refreshTimeOptionInput(
            timeInput,
            field.querySelector<HTMLSelectElement>('.js-field-time-format')?.value === '24' ? '24' : '12',
          );
        }
      }
      syncFields();
      return;
    }

    const removeOptionBtn = target.closest('.js-remove-option');
    if (removeOptionBtn) {
      removeOptionBtn.closest('.js-option-item')?.remove();
      syncFields();
      return;
    }
  });

  eventRoot.addEventListener('change', (e) => {
    const target = e.target as HTMLElement;

    if (target.matches('.js-field-show-note')) {
      const field = target.closest<HTMLElement>('.js-form-field');
      const showNote = (target as HTMLInputElement).checked;
      field?.querySelectorAll<HTMLElement>('.js-note-value').forEach((el) => {
        el.style.display = showNote ? '' : 'none';
      });
      syncFields();
    }

    if (target.matches('.js-field-time-format')) {
      const field = target.closest<HTMLElement>('.js-form-field');
      if (field) {
        const format = (target as HTMLSelectElement).value === '24' ? '24' : '12';
        syncTimeFieldFormat(field, format);
      }
      syncFields();
    }
  });

  const updateTriggerSelector =
    '.js-field-label, .js-field-variable, .js-field-placeholder, .js-field-required, .js-field-show-note, .js-field-max-files, .js-field-no-same-day, .js-field-minimum-notice-hours, .js-field-date-variable, .js-field-time-format, .js-option-value, .js-option-time-clock, .js-option-time-period, .js-note-value, .js-field-content, .js-field-enabled-day, .js-day-checkbox';

  ['input', 'change', 'keyup'].forEach((eventType) => {
    eventRoot.addEventListener(eventType, (e) => {
      const target = e.target as HTMLElement;
      if (target.matches(updateTriggerSelector)) {
        syncFields();
      }
    });
  });

  restoreFormState();
  syncFields();
  updateFieldNumbers();

  const hostForm = fieldsHiddenInput?.closest('form');
  hostForm?.addEventListener(
    'submit',
    () => {
      sortAllTimePickerOptions(root);
      syncFields();
    },
    true,
  );

  if (root instanceof HTMLElement) {
    root.dataset.zippioFormBuilderBound = '1';
  }
}

export type { SavedFieldData, SavedFieldOption } from './types';
