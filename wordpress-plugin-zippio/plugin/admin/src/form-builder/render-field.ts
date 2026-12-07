import {
  DEFAULT_TIME_DISPLAY_FORMAT,
  formatTimeFrom24Hour,
  timeInputPlaceholder,
  type TimeDisplayFormat,
} from '../../../common/time-format';
import { escapeHtml } from '../dom';
import { DEFAULT_MAX_FILES, fieldHasProperty } from '../field-types';
import { DEFAULT_PHONE_COUNTRY, PHONE_COUNTRY_CODES, PHONE_COUNTRY_LABELS } from '../generated/phone-countries-schema';
import type { SavedFieldData } from './types';

function resolveSavedTimeFormat(savedData: SavedFieldData): TimeDisplayFormat {
  return savedData.time_format === '24' ? '24' : DEFAULT_TIME_DISPLAY_FORMAT;
}

function formatStoredTimeOptionValue(raw: string, format: TimeDisplayFormat): string {
  if (raw === '') {
    return '';
  }

  if (/^\d{2}:\d{2}$/.test(raw)) {
    return formatTimeFrom24Hour(raw, format);
  }

  return raw;
}

export function buildFieldHtml(
  type: string,
  savedData: SavedFieldData,
  number: number,
  availableFieldTypes: Record<string, string>,
): string {
  let o =
    `<div class="js-form-field zippio-form-field" data-field-type="${type}" data-field-number="${number}">` +
    '<span class="js-field-drag-handle zippio-form-field__drag-handle dashicons dashicons-menu" role="img" aria-label="Drag to reorder" title="Drag to reorder"></span>' +
    '<div class="zippio-form-field__content">' +
    '<div class="zippio-form-field__header">' +
    `<div class="js-field-name">${availableFieldTypes[type]}</div>` +
    '<div class="js-remove-field zippio-form-field__remove">×</div>' +
    '</div>' +
    '<div class="zippio-form-field__body">';

  if (type === 'editor') {
    const editorId = 'editor_field_' + number;
    const editorContent = savedData.content || '';

    o +=
      '<div class="zippio-form-field__group zippio-form-field__group--full">' +
      `<div class="js-editor-container" data-editor-id="${editorId}">` +
      `<textarea id="${editorId}" class="js-field-content wp-editor-area zippio-form-field__editor">${editorContent}</textarea>` +
      '</div>' +
      '</div>';
  } else {
    o += '<div class="zippio-form-field__row">';
    o +=
      '<div class="zippio-form-field__group">' +
      '<div class="zippio-form-field__group-label">Variable:</div>' +
      `<input type="text" class="js-field-variable zippio-form-field__input" value="${escapeHtml(savedData.variable || '')}" />` +
      '</div>';
    o +=
      '<div class="zippio-form-field__group">' +
      '<div class="zippio-form-field__group-label">Label:</div>' +
      `<input type="text" class="js-field-label zippio-form-field__input" value="${escapeHtml(savedData.label || '')}" />` +
      '</div>';
    if (fieldHasProperty(type, 'placeholder')) {
      o +=
        '<div class="zippio-form-field__group">' +
        '<div class="zippio-form-field__group-label">Placeholder:</div>' +
        `<input type="text" class="js-field-placeholder zippio-form-field__input" value="${escapeHtml(savedData.placeholder || '')}" />` +
        '</div>';
    }
    o +=
      '<div class="zippio-form-field__group zippio-form-field__group--narrow">' +
      '<div class="zippio-form-field__group-label">Required:</div>' +
      '<label class="zippio-form-field__checkbox-label">' +
      `<input type="checkbox" id="required-${number}" class="js-field-required" ${savedData.is_required === true || savedData.is_required === '1' || savedData.is_required === 1 ? 'checked' : ''} />` +
      '</label>' +
      '</div>';
    if (fieldHasProperty(type, 'is_show_note')) {
      o +=
        '<div class="zippio-form-field__group zippio-form-field__group--show-note">' +
        '<div class="zippio-form-field__group-label">Show Note:</div>' +
        '<label class="zippio-form-field__checkbox-label">' +
        `<input type="checkbox" id="show-note-${number}" class="js-field-show-note" ${savedData.is_show_note == '1' ? 'checked' : ''} />` +
        '</label>' +
        '</div>';
    }
    if (fieldHasProperty(type, 'max_files')) {
      o +=
        '<div class="zippio-form-field__group zippio-form-field__group--narrow">' +
        '<div class="zippio-form-field__group-label">Max Files:</div>' +
        `<input type="number" class="js-field-max-files zippio-form-field__input" min="1" value="${savedData.max_files ?? DEFAULT_MAX_FILES}" />` +
        '</div>';
    }
    if (fieldHasProperty(type, 'phone_country')) {
      const selectedCountry =
        typeof savedData.phone_country === 'string' && savedData.phone_country !== ''
          ? savedData.phone_country
          : DEFAULT_PHONE_COUNTRY;
      o +=
        '<div class="zippio-form-field__group">' +
        '<div class="zippio-form-field__group-label">Country:</div>' +
        '<select class="js-field-phone-country zippio-form-field__input">';
      PHONE_COUNTRY_CODES.forEach((countryCode) => {
        const isSelected = countryCode === selectedCountry ? ' selected' : '';
        o += `<option value="${escapeHtml(countryCode)}"${isSelected}>${escapeHtml(PHONE_COUNTRY_LABELS[countryCode])}</option>`;
      });
      o += '</select></div>';
    }
    o += '</div>';
  }

  if (type === 'editor') {
    o +=
      '<div class="zippio-form-field__note">' +
      '<strong>Note:</strong> This field will display a WordPress rich text editor for content creation.' +
      '</div>';
  }

  if (fieldHasProperty(type, 'enabled_days')) {
    const weekdays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    const enabledDays = savedData.enabled_days || [1, 2, 3, 4, 5, 6, 0];

    o +=
      '<div class="zippio-form-field__section">' +
      '<div class="zippio-form-field__section-inner">' +
      '<div class="zippio-form-field__section-title">Enabled Days of Week:</div>' +
      '<div class="zippio-form-field__weekdays">';

    weekdays.forEach((day, index) => {
      const dayValue = index === 6 ? 0 : index + 1;
      const isChecked = enabledDays.includes(dayValue);
      o +=
        '<label class="zippio-form-field__weekday">' +
        `<input type="checkbox" class="js-field-enabled-day" value="${dayValue}" ${isChecked ? 'checked' : ''} />` +
        `<span>${day}</span>` +
        '</label>';
    });

    o +=
      '</div>' +
      '<div class="zippio-form-field__hint">Select which days of the week should be available in the date picker</div>' +
      '<label class="zippio-form-field__checkbox-label zippio-form-field__checkbox-label--block">' +
      `<input type="checkbox" class="js-field-no-same-day" ${savedData.no_same_day === true || savedData.no_same_day === '1' || savedData.no_same_day === 1 ? 'checked' : ''} />` +
      '<span>No same-day bookings</span>' +
      '</label>' +
      '</div>' +
      '</div>';
  }

  if (type === 'time') {
    const showNote = savedData.is_show_note == '1';
    const weekdayLabels = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
    const noticeHours = savedData.minimum_notice_hours ?? 0;
    const savedDateVariable = escapeHtml(savedData.date_variable || '');
    const timeFormat = resolveSavedTimeFormat(savedData);
    const timePlaceholder = timeInputPlaceholder(timeFormat);

    o +=
      '<div class="zippio-form-field__row">' +
      '<div class="zippio-form-field__group">' +
      '<div class="zippio-form-field__group-label">Time format:</div>' +
      '<select class="js-field-time-format zippio-form-field__input">' +
      `<option value="12"${timeFormat === '12' ? ' selected' : ''}>12-hour (AM/PM)</option>` +
      `<option value="24"${timeFormat === '24' ? ' selected' : ''}>24-hour</option>` +
      '</select>' +
      '</div>' +
      '<div class="zippio-form-field__group">' +
      '<div class="zippio-form-field__group-label">Minimum notice (hours):</div>' +
      `<input type="number" class="js-field-minimum-notice-hours" min="0" step="1" value="${noticeHours}" />` +
      '</div>' +
      '</div>' +
      '<div class="js-field-date-variable-wrap zippio-form-field__group" hidden>' +
      '<div class="zippio-form-field__group-label">Appointment date:</div>' +
      `<select class="js-field-date-variable" data-initial-date-variable="${savedDateVariable}"></select>` +
      '</div>';

    o +=
      '<div class="zippio-form-field__section">' +
      '<div class="zippio-form-field__section-inner">' +
      '<div class="zippio-form-field__group-label">Time Options:</div>' +
      '<div class="zippio-form-field__hint zippio-form-field__hint--spaced">Select days for each time slot. If no days are selected, the time will be available for all days.</div>' +
      '<div class="js-options-list zippio-form-field__options">';

    if (savedData.options && Array.isArray(savedData.options)) {
      savedData.options.forEach((option) => {
        const optionEnabledDays = option.enabled_days || [];

        o +=
          '<div class="js-option-item zippio-form-field__option">' +
          '<div class="zippio-form-field__option-row">' +
          `<input type="text" class="js-option-value zippio-form-field__option-input--time" placeholder="${escapeHtml(timePlaceholder)}" value="${escapeHtml(formatStoredTimeOptionValue(option.value || '', timeFormat))}" />` +
          `<input type="text" class="js-note-value zippio-form-field__option-input--note" placeholder="Note" value="${escapeHtml(option.note || '')}" style="${showNote ? '' : 'display: none;'}" />` +
          '<button type="button" class="js-remove-option button zippio-form-field__btn-remove">Remove</button>' +
          '</div>' +
          '<div class="zippio-form-field__option-days">' +
          '<span class="zippio-form-field__option-days-label">Available on:</span>' +
          '<div class="zippio-form-field__option-days-list">';

        weekdayLabels.forEach((dayLabel, dayIndex) => {
          const dayValue = dayIndex === 6 ? 0 : dayIndex + 1;
          const isChecked = optionEnabledDays.includes(dayValue);
          o +=
            '<label class="zippio-form-field__day">' +
            `<span class="zippio-form-field__day-name">${dayLabel}</span>` +
            `<input type="checkbox" class="js-day-checkbox zippio-form-field__day-checkbox" value="${dayValue}" ${isChecked ? 'checked' : ''} />` +
            '</label>';
        });

        o += '</div>' + '</div>' + '</div>';
      });
    } else {
      o +=
        '<div class="js-option-item zippio-form-field__option">' +
        '<div class="zippio-form-field__option-row">' +
        `<input type="text" class="js-option-value zippio-form-field__option-input--time" placeholder="${escapeHtml(timePlaceholder)}" />` +
        `<input type="text" class="js-note-value zippio-form-field__option-input--note" placeholder="Note" style="${showNote ? '' : 'display: none;'}" />` +
        '<button type="button" class="js-remove-option button zippio-form-field__btn-remove">Remove</button>' +
        '</div>' +
        '<div class="zippio-form-field__option-days">' +
        '<span class="zippio-form-field__option-days-label">Available on:</span>' +
        '<div class="zippio-form-field__option-days-list">';

      weekdayLabels.forEach((dayLabel, dayIndex) => {
        const dayValue = dayIndex === 6 ? 0 : dayIndex + 1;
        o +=
          '<label class="zippio-form-field__day">' +
          `<span class="zippio-form-field__day-name">${dayLabel}</span>` +
          `<input type="checkbox" class="js-day-checkbox zippio-form-field__day-checkbox" value="${dayValue}" />` +
          '</label>';
      });

      o += '</div>' + '</div>' + '</div>';
    }

    o +=
      '</div>' +
      '<button type="button" class="js-add-option button button-primary zippio-form-field__btn-add">Add Option</button>' +
      '</div>' +
      '</div>';
  }

  if (type === 'select') {
    const showNote = savedData.is_show_note == '1';
    o +=
      '<div class="zippio-form-field__section">' +
      '<div class="zippio-form-field__section-inner">' +
      '<div class="zippio-form-field__group-label">Options:</div>' +
      '<div class="js-options-list zippio-form-field__options">';
    if (savedData.options && Array.isArray(savedData.options)) {
      savedData.options.forEach((option) => {
        o +=
          '<div class="js-option-item zippio-form-field__option zippio-form-field__option--row">' +
          `<input type="text" class="js-option-value zippio-form-field__option-input--value" placeholder="Option" value="${escapeHtml(option.value || option.label || '')}" />` +
          `<input type="text" class="js-note-value zippio-form-field__option-input--value" placeholder="Note" value="${escapeHtml(option.note || '')}" style="${showNote ? '' : 'display: none;'}" />` +
          '<button type="button" class="js-remove-option button zippio-form-field__btn-remove">Remove</button>' +
          '</div>';
      });
    } else {
      o +=
        '<div class="js-option-item zippio-form-field__option zippio-form-field__option--row">' +
        '<input type="text" class="js-option-value zippio-form-field__option-input--value" placeholder="Option" />' +
        `<input type="text" class="js-note-value zippio-form-field__option-input--value" placeholder="Note" style="${showNote ? '' : 'display: none;'}" />` +
        '<button type="button" class="js-remove-option button zippio-form-field__btn-remove">Remove</button>' +
        '</div>';
    }

    o +=
      '</div>' +
      '<button type="button" class="js-add-option button button-primary zippio-form-field__btn-add">Add Option</button>' +
      '</div>' +
      '</div>';
  }

  o += '</div>' + '</div>' + '</div>';

  return o;
}
