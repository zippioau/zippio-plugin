import { parseTimeTo24Hour } from '../../../common/time-format';
import { readTimeOptionValueFromDom } from './time-option-input';
import { qsa } from '../dom';
import { DEFAULT_MAX_FILES, fieldHasProperty } from '../field-types';
import { refreshAppointmentDateSelects } from './appointment-date-sync';
import type { SavedFieldData, SavedFieldOption } from './types';

export function parseMinimumNoticeHoursForSerialize(raw: string): number | string {
  const trimmed = raw.trim();
  if (trimmed === '') {
    return 0;
  }

  if (!/^-?\d+$/.test(trimmed)) {
    return trimmed;
  }

  return Number.parseInt(trimmed, 10);
}

export function updateFormFields(fieldsHiddenInput: HTMLInputElement | null): void {
  refreshAppointmentDateSelects();

  const dateFieldCount = qsa<HTMLElement>('.js-form-field[data-field-type="date"]').length;

  const fields: SavedFieldData[] = [];

  qsa<HTMLElement>('.js-form-field').forEach((fieldEl) => {
    const fieldData: SavedFieldData = {
      type: fieldEl.dataset.fieldType || '',
      options: [],
    };

    if (fieldData.type === 'editor') {
      const editorId = fieldEl.querySelector<HTMLElement>('.js-editor-container')?.dataset.editorId;
      let content: string;

      if (typeof wp !== 'undefined' && wp.editor && wp.editor.getContent) {
        try {
          content = wp.editor.getContent(editorId);
        } catch (e) {
          content = (fieldEl.querySelector<HTMLTextAreaElement>('.js-field-content')?.value) || '';
        }
      } else if (typeof tinymce !== 'undefined') {
        const editor = tinymce.get(editorId);
        if (editor) {
          content = editor.getContent();
        } else {
          content = (fieldEl.querySelector<HTMLTextAreaElement>('.js-field-content')?.value) || '';
        }
      } else {
        content = (fieldEl.querySelector<HTMLTextAreaElement>('.js-field-content')?.value) || '';
      }

      fieldData.content = content;
    } else {
      fieldData.label = fieldEl.querySelector<HTMLInputElement>('.js-field-label')?.value || '';
      fieldData.variable = fieldEl.querySelector<HTMLInputElement>('.js-field-variable')?.value || '';
      fieldData.is_required = !!fieldEl.querySelector<HTMLInputElement>('.js-field-required')?.checked;

      if (fieldHasProperty(fieldData.type, 'placeholder')) {
        fieldData.placeholder = fieldEl.querySelector<HTMLInputElement>('.js-field-placeholder')?.value || '';
      }

      if (fieldHasProperty(fieldData.type, 'is_show_note')) {
        fieldData.is_show_note = !!fieldEl.querySelector<HTMLInputElement>('.js-field-show-note')?.checked;
      }

      if (fieldHasProperty(fieldData.type, 'max_files')) {
        const maxFilesValue = fieldEl.querySelector<HTMLInputElement>('.js-field-max-files')?.value || String(DEFAULT_MAX_FILES);
        const maxFiles = parseInt(maxFilesValue, 10);
        if (!Number.isNaN(maxFiles) && maxFiles >= 1) {
          fieldData.max_files = maxFiles;
        }
      }

      if (fieldHasProperty(fieldData.type, 'enabled_days')) {
        const enabledDays: number[] = [];
        fieldEl.querySelectorAll<HTMLInputElement>('.js-field-enabled-day:checked').forEach((cb) => {
          enabledDays.push(parseInt(cb.value, 10));
        });
        fieldData.enabled_days = enabledDays;
      }

      if (fieldHasProperty(fieldData.type, 'no_same_day')) {
        fieldData.no_same_day = !!fieldEl.querySelector<HTMLInputElement>('.js-field-no-same-day')?.checked;
      }

      if (fieldHasProperty(fieldData.type, 'minimum_notice_hours')) {
        const raw = fieldEl.querySelector<HTMLInputElement>('.js-field-minimum-notice-hours')?.value ?? '0';
        fieldData.minimum_notice_hours = parseMinimumNoticeHoursForSerialize(raw);
      }

      if (fieldHasProperty(fieldData.type, 'date_variable') && dateFieldCount >= 2) {
        const dateVariable = fieldEl.querySelector<HTMLSelectElement>('.js-field-date-variable')?.value ?? '';
        if (dateVariable !== '') {
          fieldData.date_variable = dateVariable;
        }
      }

      if (fieldHasProperty(fieldData.type, 'phone_country')) {
        const phoneCountry = fieldEl.querySelector<HTMLSelectElement>('.js-field-phone-country')?.value ?? '';
        if (phoneCountry !== '') {
          fieldData.phone_country = phoneCountry;
        }
      }

      const timeFormat =
        fieldData.type === 'time'
          ? fieldEl.querySelector<HTMLSelectElement>('.js-field-time-format')?.value === '24'
            ? '24'
            : '12'
          : '12';

      if (fieldHasProperty(fieldData.type, 'time_format')) {
        fieldData.time_format = timeFormat;
      }

      fieldEl.querySelectorAll<HTMLElement>('.js-option-item').forEach((optionEl) => {
        const rawOptionValue =
          fieldData.type === 'time'
            ? readTimeOptionValueFromDom(optionEl, timeFormat)
            : (optionEl.querySelector<HTMLInputElement>('.js-option-value')?.value || '').trim();
        const noteValue = (optionEl.querySelector<HTMLInputElement>('.js-note-value')?.value || '').trim();
        let optionValue = rawOptionValue;
        if (fieldData.type === 'time' && rawOptionValue !== '') {
          const normalized = parseTimeTo24Hour(rawOptionValue, timeFormat);
          if (normalized) {
            optionValue = normalized;
          }
        }

        if (optionValue !== '') {
          const optionData: SavedFieldOption = {
            value: optionValue,
            note: noteValue,
          };

          if (fieldData.type === 'time') {
            const enabledDays: number[] = [];
            optionEl.querySelectorAll<HTMLInputElement>('.js-day-checkbox:checked').forEach((cb) => {
              enabledDays.push(parseInt(cb.value, 10));
            });
            optionData.enabled_days = enabledDays;
          }

          fieldData.options!.push(optionData);
        }
      });
    }

    fields.push(fieldData);
  });

  if (fieldsHiddenInput) {
    fieldsHiddenInput.value = JSON.stringify(fields);
  }
}

export function updateFieldNumbers(): void {
  qsa<HTMLElement>('.js-form-field').forEach((fieldEl, index) => {
    const newNumber = index + 1;
    fieldEl.dataset.fieldNumber = String(newNumber);
    fieldEl.querySelectorAll<HTMLElement>('.field_counter').forEach((el) => {
      el.textContent = String(newNumber);
    });
  });
}
