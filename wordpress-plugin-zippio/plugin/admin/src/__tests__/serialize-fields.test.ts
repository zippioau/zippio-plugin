import { beforeEach, describe, expect, it } from 'vitest';
import { FIELD_TYPE_LABELS } from '../field-types';
import { buildFieldHtml } from '../form-builder/render-field';
import { sortTimePickerOptionsInField } from '../form-builder/sort-time-options';
import { updateFormFields } from '../form-builder/serialize-fields';

describe('updateFormFields', () => {
  let fieldsHiddenInput: HTMLInputElement;

  beforeEach(() => {
    document.body.innerHTML = '<input type="hidden" name="fields" />';
    fieldsHiddenInput = document.querySelector<HTMLInputElement>('input[name="fields"]')!;
  });

  function addField(type: string, savedData: Record<string, unknown>, number: number): void {
    document.body.insertAdjacentHTML(
      'beforeend',
      buildFieldHtml(type, savedData, number, FIELD_TYPE_LABELS),
    );
  }

  describe('add and remove fields', () => {
    it('serializes multiple added fields in DOM order', () => {
      addField('text', { variable: 'name', label: 'Name' }, 1);
      addField('email', { variable: 'email', label: 'Email' }, 2);

      updateFormFields(fieldsHiddenInput);

      const fields = JSON.parse(fieldsHiddenInput.value);
      expect(fields).toHaveLength(2);
      expect(fields[0]).toMatchObject({ type: 'text', variable: 'name', label: 'Name' });
      expect(fields[1]).toMatchObject({ type: 'email', variable: 'email', label: 'Email' });
    });

    it('omits removed fields from serialized output', () => {
      addField('text', { variable: 'name', label: 'Name' }, 1);
      addField('email', { variable: 'email', label: 'Email' }, 2);

      document.querySelector('.js-form-field[data-field-number="1"]')?.remove();

      updateFormFields(fieldsHiddenInput);

      const fields = JSON.parse(fieldsHiddenInput.value);
      expect(fields).toHaveLength(1);
      expect(fields[0]).toMatchObject({ type: 'email', variable: 'email' });
    });
  });

  describe('reorder fields', () => {
    it('reflects DOM reordering in serialized field order', () => {
      addField('text', { variable: 'first', label: 'First' }, 1);
      addField('text', { variable: 'second', label: 'Second' }, 2);
      addField('text', { variable: 'third', label: 'Third' }, 3);

      const sortable = document.createElement('div');
      const fields = Array.from(document.querySelectorAll<HTMLElement>('.js-form-field'));
      fields.forEach((field) => sortable.appendChild(field));
      document.body.appendChild(sortable);

      sortable.insertBefore(fields[2], fields[0]);

      updateFormFields(fieldsHiddenInput);

      const serialized = JSON.parse(fieldsHiddenInput.value);
      expect(serialized.map((field: { variable: string }) => field.variable)).toEqual([
        'third',
        'first',
        'second',
      ]);
    });
  });

  describe('phone fields', () => {
    it('serializes phone_country from the country select', () => {
      addField('phone', { variable: 'mobile', label: 'Mobile', phone_country: 'gb' }, 1);

      const countrySelect = document.querySelector<HTMLSelectElement>('.js-field-phone-country')!;
      countrySelect.value = 'us';

      updateFormFields(fieldsHiddenInput);

      const fields = JSON.parse(fieldsHiddenInput.value);
      expect(fields[0].phone_country).toBe('us');
    });
  });

  describe('file fields', () => {
    it('serializes max_files from file field input', () => {
      document.body.insertAdjacentHTML(
        'beforeend',
        buildFieldHtml(
          'file',
          { variable: 'resume', label: 'Resume', max_files: 5 },
          1,
          FIELD_TYPE_LABELS,
        ),
      );

      updateFormFields(fieldsHiddenInput);

      const fields = JSON.parse(fieldsHiddenInput.value);
      expect(fields).toHaveLength(1);
      expect(fields[0].max_files).toBe(5);
    });

    it('defaults max_files to 10 when input is empty', () => {
      document.body.insertAdjacentHTML(
        'beforeend',
        buildFieldHtml('file', { variable: 'resume', label: 'Resume' }, 1, FIELD_TYPE_LABELS),
      );

      const maxFilesInput = document.querySelector<HTMLInputElement>('.js-field-max-files')!;
      maxFilesInput.value = '';

      updateFormFields(fieldsHiddenInput);

      const fields = JSON.parse(fieldsHiddenInput.value);
      expect(fields[0].max_files).toBe(10);
    });

    it('round-trips max_files through render and serialize', () => {
      document.body.insertAdjacentHTML(
        'beforeend',
        buildFieldHtml(
          'file',
          { variable: 'attachments', label: 'Attachments', max_files: 3 },
          1,
          FIELD_TYPE_LABELS,
        ),
      );

      updateFormFields(fieldsHiddenInput);
      const serialized = JSON.parse(fieldsHiddenInput.value);

      document.body.innerHTML = '<input type="hidden" name="fields" />';
      fieldsHiddenInput = document.querySelector<HTMLInputElement>('input[name="fields"]')!;
      document.body.insertAdjacentHTML(
        'beforeend',
        buildFieldHtml('file', serialized[0], 1, FIELD_TYPE_LABELS),
      );

      const restoredInput = document.querySelector<HTMLInputElement>('.js-field-max-files')!;
      expect(restoredInput.value).toBe('3');

      updateFormFields(fieldsHiddenInput);
      const roundTripped = JSON.parse(fieldsHiddenInput.value);
      expect(roundTripped[0].max_files).toBe(3);
    });
  });

  describe('booking rules', () => {
    it('sorts time options in ascending order when preparing to save', () => {
      addField(
        'time',
        {
          variable: 'preferred_time',
          label: 'Preferred Time',
          time_format: '24',
          options: [
            { value: '17:00', note: 'late' },
            { value: '09:00', note: 'early' },
            { value: '12:30', note: 'mid' },
          ],
        },
        1,
      );

      const field = document.querySelector<HTMLElement>('.js-form-field[data-field-type="time"]')!;
      sortTimePickerOptionsInField(field);
      updateFormFields(fieldsHiddenInput);

      const fields = JSON.parse(fieldsHiddenInput.value);
      expect(fields[0].options.map((option: { value: string }) => option.value)).toEqual([
        '09:00',
        '12:30',
        '17:00',
      ]);
      expect(fields[0].options.map((option: { note: string }) => option.note)).toEqual(['early', 'mid', 'late']);

      const domValues = Array.from(field.querySelectorAll<HTMLInputElement>('.js-option-time-clock')).map(
        (input) => input.value,
      );
      expect(domValues).toEqual(['09:00', '12:30', '17:00']);
    });

    it('normalizes 12-hour time options to HH:MM when serializing', () => {
      addField(
        'time',
        {
          variable: 'preferred_time',
          label: 'Preferred Time',
          time_format: '12',
          options: [{ value: '09:00', note: '' }],
        },
        1,
      );

      const optionInput = document.querySelector<HTMLInputElement>('.js-option-time-clock')!;
      const periodSelect = document.querySelector<HTMLSelectElement>('.js-option-time-period')!;
      optionInput.value = '12:30';
      periodSelect.value = 'PM';

      updateFormFields(fieldsHiddenInput);

      const fields = JSON.parse(fieldsHiddenInput.value);
      expect(fields[0].time_format).toBe('12');
      expect(fields[0].options[0].value).toBe('12:30');
    });

    it('serializes no_same_day and minimum_notice_hours defaults', () => {
      addField('date', { variable: 'preferred_date', label: 'Preferred Date' }, 1);
      addField(
        'time',
        {
          variable: 'preferred_time',
          label: 'Preferred Time',
          options: [{ value: '09:00', note: '' }],
        },
        2,
      );

      updateFormFields(fieldsHiddenInput);

      const fields = JSON.parse(fieldsHiddenInput.value);
      expect(fields[0].no_same_day).toBe(false);
      expect(fields[1].minimum_notice_hours).toBe(0);
      expect(fields[1].date_variable).toBeUndefined();
    });

    it('omits date_variable when only one date field exists', () => {
      addField('date', { variable: 'only_date', label: 'Only Date' }, 1);
      addField(
        'time',
        {
          variable: 'preferred_time',
          label: 'Preferred Time',
          options: [{ value: '09:00', note: '' }],
          date_variable: 'only_date',
        },
        2,
      );

      updateFormFields(fieldsHiddenInput);

      const fields = JSON.parse(fieldsHiddenInput.value);
      expect(fields[1].date_variable).toBeUndefined();
    });

    it('serializes fractional minimum_notice_hours for server rejection', () => {
      addField(
        'time',
        {
          variable: 'preferred_time',
          label: 'Preferred Time',
          options: [{ value: '09:00', note: '' }],
        },
        1,
      );

      const noticeInput = document.querySelector<HTMLInputElement>('.js-field-minimum-notice-hours')!;
      noticeInput.value = '1.5';

      updateFormFields(fieldsHiddenInput);

      const fields = JSON.parse(fieldsHiddenInput.value);
      expect(fields[0].minimum_notice_hours).toBe('1.5');
    });

    it('serializes negative minimum_notice_hours for server rejection', () => {
      addField(
        'time',
        {
          variable: 'preferred_time',
          label: 'Preferred Time',
          options: [{ value: '09:00', note: '' }],
        },
        1,
      );

      const noticeInput = document.querySelector<HTMLInputElement>('.js-field-minimum-notice-hours')!;
      noticeInput.value = '-2';

      updateFormFields(fieldsHiddenInput);

      const fields = JSON.parse(fieldsHiddenInput.value);
      expect(fields[0].minimum_notice_hours).toBe(-2);
    });

    it('persists date_variable when two date fields exist', () => {
      addField('date', { variable: 'first_date', label: 'First Date' }, 1);
      addField('date', { variable: 'second_date', label: 'Second Date' }, 2);
      addField(
        'time',
        {
          variable: 'preferred_time',
          label: 'Preferred Time',
          options: [{ value: '09:00', note: '' }],
          date_variable: 'second_date',
        },
        3,
      );

      updateFormFields(fieldsHiddenInput);

      const fields = JSON.parse(fieldsHiddenInput.value);
      expect(fields[2].date_variable).toBe('second_date');
    });
  });
});
