import { escapeHtml } from '../dom';
import { DEFAULT_PHONE_COUNTRY } from '../generated/phone-countries-schema';
import type { SavedFieldData, SavedFieldOption } from '../form-builder/types';

function isFieldRequired(field: SavedFieldData): boolean {
  const value = field.is_required;
  return value === true || value === '1' || value === 1;
}

function fieldClass(field: SavedFieldData): string {
  return isFieldRequired(field) ? 'zippio-field zippio-field--required' : 'zippio-field';
}

function previewMessageMarkup(): string {
  return `
        <div class="zippio-message zippio-message--success zippio-preview-message zippio-preview-message--success">
          Thank you. Your submission was received.
        </div>
        <div class="zippio-message zippio-message--error zippio-preview-message zippio-preview-message--error">
          Please correct the errors below and try again.
        </div>
  `.trim();
}

function renderOptionNotes(field: SavedFieldData): string {
  if (!field.options?.length) {
    return '';
  }

  return field.options
    .map((option, index) => {
      if (!option.note) {
        return '';
      }

      return `<div class="zippio-field__note" data-index="${index + 1}" style="display:none">${escapeHtml(option.note)}</div>`;
    })
    .join('');
}

function renderSelectOptions(options: SavedFieldOption[] | undefined): string {
  const items = options ?? [];
  return items
    .map((option) => {
      const value = escapeHtml(option.value ?? '');
      const note = option.note ? ` data-note="${escapeHtml(option.note)}"` : '';
      return `<option value="${value}"${note}>${value}</option>`;
    })
    .join('');
}

function renderTimeOptions(options: SavedFieldOption[] | undefined): string {
  const items = options ?? [];
  return items
    .map((option) => {
      const value = escapeHtml(option.value ?? '');
      const enabledDays = Array.isArray(option.enabled_days) ? option.enabled_days : [1, 2, 3, 4, 5, 6, 0];
      const note = option.note ? ` data-note="${escapeHtml(option.note)}"` : '';
      return `<option value="${value}"${note} data-enabled-days="${escapeHtml(JSON.stringify(enabledDays))}">${value}</option>`;
    })
    .join('');
}

function resolveTimeFieldPairedDateVariable(
  fields: SavedFieldData[],
  timeField: SavedFieldData,
): string | null {
  const dateVariables = fields
    .filter((field) => field.type === 'date' && typeof field.variable === 'string' && field.variable !== '')
    .map((field) => field.variable as string);

  if (dateVariables.length === 0) {
    return null;
  }

  const candidate = timeField.date_variable;
  if (typeof candidate === 'string' && candidate !== '' && dateVariables.includes(candidate)) {
    return candidate;
  }

  return dateVariables[0];
}

function renderFieldMarkup(field: SavedFieldData, fields: SavedFieldData[]): string {
  const type = field.type ?? '';
  const label = escapeHtml(field.label ?? '');
  const placeholder = escapeHtml(field.placeholder ?? '');
  const variable = escapeHtml(field.variable ?? '');

  switch (type) {
    case 'text':
      return `
        <div class="${fieldClass(field)}" data-variable="${variable}">
          <div class="zippio-field__label">${label}</div>
          <div class="zippio-field__input">
            <input class="zippio-input" type="text" placeholder="${placeholder}" />
          </div>
        </div>
      `.trim();

    case 'email':
      return `
        <div class="${fieldClass(field)}" data-variable="${variable}">
          <div class="zippio-field__label">${label}</div>
          <div class="zippio-field__input">
            <input class="zippio-input" type="email" placeholder="${placeholder}" />
          </div>
        </div>
      `.trim();

    case 'phone': {
      const phoneCountry =
        typeof field.phone_country === 'string' && field.phone_country !== ''
          ? escapeHtml(field.phone_country)
          : DEFAULT_PHONE_COUNTRY;
      return `
        <div class="${fieldClass(field)}" data-variable="${variable}">
          <div class="zippio-field__label">${label}</div>
          <div class="zippio-field__input">
            <input class="zippio-input js-zippio-phone" type="tel" placeholder="${placeholder}" data-phone-country="${phoneCountry}" />
          </div>
        </div>
      `.trim();
    }

    case 'address':
      return `
        <div class="${fieldClass(field)}" data-variable="${variable}">
          <div class="zippio-field__label">${label}</div>
          <div class="zippio-field__input">
            <input class="zippio-input js-zippio-address" type="text" placeholder="${placeholder}" />
          </div>
        </div>
      `.trim();

    case 'select':
      return `
        <div class="${fieldClass(field)}" data-variable="${variable}">
          <div class="zippio-field__label">${label}</div>
          <div class="zippio-field__input">
            <select class="js-zippio-select zippio-input" data-placeholder="${placeholder || 'Select...'}">
              <option value="" disabled selected></option>
              ${renderSelectOptions(field.options)}
            </select>
          </div>
          ${renderOptionNotes(field)}
        </div>
      `.trim();

    case 'time': {
      const minimumNoticeHours =
        typeof field.minimum_notice_hours === 'number'
          ? field.minimum_notice_hours
          : Number.parseInt(String(field.minimum_notice_hours ?? '0'), 10) || 0;
      const pairedDateVariable = resolveTimeFieldPairedDateVariable(fields, field);
      const timeBookingAttrs = ` data-minimum-notice-hours="${minimumNoticeHours}"${
        pairedDateVariable ? ` data-date-field="${escapeHtml(pairedDateVariable)}"` : ''
      }`;
      return `
        <div class="${fieldClass(field)}" data-variable="${variable}">
          <div class="zippio-field__label">${label}</div>
          <div class="zippio-field__input">
            <select class="js-zippio-select js-zippio-time zippio-input" data-placeholder="${placeholder || 'Select time...'}"${timeBookingAttrs}>
              <option value="" disabled selected></option>
              ${renderTimeOptions(field.options)}
            </select>
          </div>
          ${renderOptionNotes(field)}
        </div>
      `.trim();
    }

    case 'textarea':
      return `
        <div class="${fieldClass(field)}" data-variable="${variable}">
          <div class="zippio-field__label">${label}</div>
          <div class="zippio-field__input">
            <textarea class="zippio-input" rows="4" placeholder="${placeholder}"></textarea>
          </div>
        </div>
      `.trim();

    case 'date': {
      const enabledDays = Array.isArray(field.enabled_days) ? field.enabled_days : [1, 2, 3, 4, 5, 6, 0];
      const noSameDay =
        field.no_same_day === true || field.no_same_day === 1 || field.no_same_day === '1';
      return `
        <div class="${fieldClass(field)}" data-variable="${variable}">
          <div class="zippio-field__label">${label}</div>
          <div class="zippio-field__input">
            <input
              class="zippio-input js-zippio-datepicker"
              type="text"
              data-field-variable="${variable}"
              data-enabled-days="${escapeHtml(JSON.stringify(enabledDays))}"
              data-no-same-day="${noSameDay ? '1' : '0'}"
            />
          </div>
        </div>
      `.trim();
    }

    case 'file':
      return `
        <div class="${fieldClass(field)}" data-variable="${variable}">
          <label class="zippio-field__label">${label}</label>
          <div class="zippio-field__input">
            <input class="zippio-input-file" type="file" multiple />
          </div>
        </div>
      `.trim();

    case 'editor':
      if (!field.content) {
        return '';
      }

      return `
        <div class="${fieldClass(field)}" data-variable="${variable}">
          <div class="zippio-content">${field.content}</div>
        </div>
      `.trim();

    default:
      return '';
  }
}

export function createFormPreviewMarkup(fields: SavedFieldData[]): string {
  const fieldMarkup = fields
    .filter((field) => Boolean(field.type))
    .map((field) => renderFieldMarkup(field, fields))
    .filter((markup) => markup !== '')
    .join('\n');

  return `
    <div class="zippio-container zippio-theme-minimal" data-form-id="preview">
      <div class="zippio-form">
        ${fieldMarkup ? `<div class="zippio-fields">${fieldMarkup}</div>` : ''}
        <div class="zippio-submit-wrapper">
          <button class="zippio-submit" type="button">Send</button>
        </div>
        ${previewMessageMarkup()}
      </div>
    </div>
  `.trim();
}