import { beforeEach, describe, expect, it } from 'vitest';
import { FIELD_TYPE_LABELS } from '../field-types';
import { buildFieldHtml } from '../form-builder/render-field';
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
});
