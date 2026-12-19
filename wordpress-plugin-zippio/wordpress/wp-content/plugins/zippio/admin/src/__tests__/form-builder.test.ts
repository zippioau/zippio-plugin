import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

const { sortableCreateMock } = vi.hoisted(() => ({
  sortableCreateMock: vi.fn(),
}));

vi.mock('sortablejs', () => ({
  default: {
    create: sortableCreateMock,
  },
}));

import { initFormBuilder } from '../form-builder';

function createFormBuilderMarkup(): string {
  return `
    <div class="js-sortable-fields"></div>
    <input type="hidden" name="fields" value="" />
    <select id="field-type-select">
      <option value="">Select a field type</option>
      <option value="text">Text</option>
    </select>
    <button type="button" class="js-add-field-btn">Add Field</button>
  `;
}

describe('initFormBuilder', () => {
  beforeEach(() => {
    document.body.innerHTML = createFormBuilderMarkup();
    sortableCreateMock.mockClear();
  });

  afterEach(() => {
    vi.restoreAllMocks();
    delete (globalThis as typeof globalThis & { zippioFormData?: unknown }).zippioFormData;
  });

  describe('SortableJS drag handle configuration', () => {
    it('initializes Sortable with the drag handle selector', () => {
      const sortableFields = document.querySelector<HTMLElement>('.js-sortable-fields')!;

      initFormBuilder({
        root: document,
        sortableFields,
        fieldsHiddenInput: document.querySelector<HTMLInputElement>('input[name="fields"]'),
        fieldTypeSelect: document.querySelector<HTMLSelectElement>('#field-type-select'),
      });

      expect(sortableCreateMock).toHaveBeenCalledTimes(1);
      expect(sortableCreateMock).toHaveBeenCalledWith(
        sortableFields,
        expect.objectContaining({
          handle: '.js-field-drag-handle',
          animation: 150,
          draggable: '.js-form-field',
          onUpdate: expect.any(Function),
        }),
      );
    });

    it('does not initialize Sortable when the sortable container is missing', () => {
      initFormBuilder({
        root: document,
        sortableFields: null,
        fieldsHiddenInput: document.querySelector<HTMLInputElement>('input[name="fields"]'),
        fieldTypeSelect: document.querySelector<HTMLSelectElement>('#field-type-select'),
      });

      expect(sortableCreateMock).not.toHaveBeenCalled();
    });

    it('syncs serialized fields when Sortable reports an update', () => {
      const sortableFields = document.querySelector<HTMLElement>('.js-sortable-fields')!;
      const fieldsHiddenInput = document.querySelector<HTMLInputElement>('input[name="fields"]')!;

      initFormBuilder({
        root: document,
        sortableFields,
        fieldsHiddenInput,
        fieldTypeSelect: document.querySelector<HTMLSelectElement>('#field-type-select'),
      });

      const onUpdate = sortableCreateMock.mock.calls[0]?.[1]?.onUpdate as (() => void) | undefined;
      expect(onUpdate).toBeTypeOf('function');

      sortableFields.innerHTML = `
        <div class="js-form-field" data-field-type="text" data-field-number="1">
          <span class="js-field-drag-handle"></span>
          <div class="zippio-form-field__content">
            <input class="js-field-variable" value="second" />
            <input class="js-field-label" value="Second" />
          </div>
        </div>
        <div class="js-form-field" data-field-type="text" data-field-number="2">
          <span class="js-field-drag-handle"></span>
          <div class="zippio-form-field__content">
            <input class="js-field-variable" value="first" />
            <input class="js-field-label" value="First" />
          </div>
        </div>
      `;

      onUpdate?.();

      const fields = JSON.parse(fieldsHiddenInput.value);
      expect(fields.map((field: { variable: string }) => field.variable)).toEqual(['second', 'first']);
    });

    it('updates field numbers when Sortable reports an update', () => {
      const sortableFields = document.querySelector<HTMLElement>('.js-sortable-fields')!;
      const fieldsHiddenInput = document.querySelector<HTMLInputElement>('input[name="fields"]')!;

      initFormBuilder({
        root: document,
        sortableFields,
        fieldsHiddenInput,
        fieldTypeSelect: document.querySelector<HTMLSelectElement>('#field-type-select'),
      });

      const onUpdate = sortableCreateMock.mock.calls[0]?.[1]?.onUpdate as (() => void) | undefined;

      sortableFields.innerHTML = `
        <div class="js-form-field" data-field-type="text" data-field-number="9">
          <span class="js-field-drag-handle"></span>
          <div class="zippio-form-field__content">
            <input class="js-field-variable" value="first" />
            <input class="js-field-label" value="First" />
          </div>
        </div>
        <div class="js-form-field" data-field-type="text" data-field-number="4">
          <span class="js-field-drag-handle"></span>
          <div class="zippio-form-field__content">
            <input class="js-field-variable" value="second" />
            <input class="js-field-label" value="Second" />
          </div>
        </div>
      `;

      onUpdate?.();

      const fieldNumbers = Array.from(document.querySelectorAll<HTMLElement>('.js-form-field')).map(
        (field) => field.dataset.fieldNumber,
      );

      expect(fieldNumbers).toEqual(['1', '2']);
    });

    it('calls onFieldsChange when Sortable reports an update', () => {
      const sortableFields = document.querySelector<HTMLElement>('.js-sortable-fields')!;
      const fieldsHiddenInput = document.querySelector<HTMLInputElement>('input[name="fields"]')!;
      const onFieldsChange = vi.fn();

      initFormBuilder(
        {
          root: document,
          sortableFields,
          fieldsHiddenInput,
          fieldTypeSelect: document.querySelector<HTMLSelectElement>('#field-type-select'),
        },
        { onFieldsChange },
      );

      const onUpdate = sortableCreateMock.mock.calls[0]?.[1]?.onUpdate as (() => void) | undefined;
      onFieldsChange.mockClear();

      sortableFields.innerHTML = `
        <div class="js-form-field" data-field-type="text" data-field-number="1">
          <span class="js-field-drag-handle"></span>
          <div class="zippio-form-field__content">
            <input class="js-field-variable" value="name" />
            <input class="js-field-label" value="Name" />
          </div>
        </div>
      `;

      onUpdate?.();

      expect(onFieldsChange).toHaveBeenCalledTimes(1);
    });
  });

  describe('added field markup', () => {
    it('appends fields with a drag handle when adding from the UI', () => {
      const sortableFields = document.querySelector<HTMLElement>('.js-sortable-fields')!;
      const fieldTypeSelect = document.querySelector<HTMLSelectElement>('#field-type-select')!;

      initFormBuilder({
        root: document,
        sortableFields,
        fieldsHiddenInput: document.querySelector<HTMLInputElement>('input[name="fields"]'),
        fieldTypeSelect,
      });

      fieldTypeSelect.value = 'text';
      document.querySelector<HTMLButtonElement>('.js-add-field-btn')?.click();

      const addedField = sortableFields.querySelector<HTMLElement>('.js-form-field');
      expect(addedField?.querySelector('.js-field-drag-handle')).not.toBeNull();
      expect(addedField?.querySelector('.zippio-form-field__content')).not.toBeNull();
      expect(addedField?.firstElementChild?.classList.contains('js-field-drag-handle')).toBe(true);
    });
  });
});
