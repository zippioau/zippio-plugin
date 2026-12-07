import { describe, expect, it } from 'vitest';
import { FIELD_TYPE_LABELS } from '../field-types';
import { buildFieldHtml } from '../form-builder/render-field';

describe('buildFieldHtml', () => {
  const availableFieldTypes = FIELD_TYPE_LABELS;

  describe('drag handle', () => {
    const dragHandleMarkup =
      '<span class="js-field-drag-handle zippio-form-field__drag-handle dashicons dashicons-menu" role="img" aria-label="Drag to reorder" title="Drag to reorder"></span>';

    it('renders a drag handle as the only reorder control', () => {
      const html = buildFieldHtml(
        'text',
        { variable: 'name', label: 'Name' },
        1,
        availableFieldTypes,
      );

      expect(html).toContain(dragHandleMarkup);
      expect(html).toContain('class="zippio-form-field__content"');
    });

    it('renders exactly one drag handle per field', () => {
      const html = buildFieldHtml(
        'text',
        { variable: 'name', label: 'Name' },
        1,
        availableFieldTypes,
      );

      expect(html.match(/js-field-drag-handle/g)).toHaveLength(1);
    });

    it('places the drag handle before the content wrapper', () => {
      const html = buildFieldHtml(
        'text',
        { variable: 'name', label: 'Name' },
        1,
        availableFieldTypes,
      );

      expect(html).toContain(
        `${dragHandleMarkup}<div class="zippio-form-field__content">`,
      );
    });

    it('keeps the drag handle outside the content wrapper', () => {
      const html = buildFieldHtml(
        'text',
        { variable: 'name', label: 'Name' },
        1,
        availableFieldTypes,
      );

      const contentStart = html.indexOf('<div class="zippio-form-field__content">');
      const contentEnd = html.lastIndexOf('</div>');

      expect(contentStart).toBeGreaterThan(-1);
      expect(html.slice(0, contentStart)).toContain('js-field-drag-handle');
      expect(html.slice(contentStart, contentEnd)).not.toContain('js-field-drag-handle');
    });

    it.each(['text', 'file', 'editor', 'select', 'time'] as const)(
      'renders a drag handle for %s fields',
      (type) => {
        const savedData =
          type === 'editor'
            ? { content: '<p>Hi</p>' }
            : { variable: 'field', label: 'Field' };

        const html = buildFieldHtml(type, savedData, 1, availableFieldTypes);

        expect(html).toContain(dragHandleMarkup);
        expect(html).toContain('class="zippio-form-field__content"');
      },
    );
  });

  describe('file fields', () => {
    it('renders variable input for file fields', () => {
      const html = buildFieldHtml(
        'file',
        { variable: 'resume', label: 'Resume', is_required: true },
        1,
        availableFieldTypes,
      );

      expect(html).toContain('class="js-field-variable');
      expect(html).toContain('value="resume"');
    });

    it('does not render placeholder input for file fields', () => {
      const html = buildFieldHtml(
        'file',
        { variable: 'resume', label: 'Resume', placeholder: 'Should not appear' },
        1,
        availableFieldTypes,
      );

      expect(html).not.toContain('js-field-placeholder');
    });

    it('renders label and required controls for file fields', () => {
      const html = buildFieldHtml(
        'file',
        { variable: 'resume', label: 'Resume', is_required: true },
        2,
        availableFieldTypes,
      );

      expect(html).toContain('class="js-field-label');
      expect(html).toContain('value="Resume"');
      expect(html).toContain('id="required-2"');
      expect(html).toContain('class="js-field-required" checked');
    });

    it('renders max_files input with default value for file fields', () => {
      const html = buildFieldHtml(
        'file',
        { variable: 'resume', label: 'Resume' },
        1,
        availableFieldTypes,
      );

      expect(html).toContain('class="js-field-max-files');
      expect(html).toContain('min="1"');
      expect(html).toContain('value="10"');
    });

    it('renders saved max_files value for file fields', () => {
      const html = buildFieldHtml(
        'file',
        { variable: 'resume', label: 'Resume', max_files: 3 },
        1,
        availableFieldTypes,
      );

      expect(html).toContain('class="js-field-max-files');
      expect(html).toContain('value="3"');
    });
  });

  describe('editor fields', () => {
    it('wraps the editor in a group with the --full modifier for full-width layout', () => {
      const html = buildFieldHtml('editor', { content: '<p>Hi</p>' }, 1, availableFieldTypes);

      expect(html).toContain(
        'class="zippio-form-field__group zippio-form-field__group--full"',
      );
      expect(html.match(/zippio-form-field__group--full/g)).toHaveLength(1);
    });

    it('renders js-editor-container with a stable data-editor-id', () => {
      const html = buildFieldHtml('editor', {}, 3, availableFieldTypes);

      expect(html).toContain('class="js-editor-container"');
      expect(html).toContain('data-editor-id="editor_field_3"');
    });

    it('renders textarea with editor id, classes, and saved content', () => {
      const html = buildFieldHtml('editor', { content: '<p>Hello</p>' }, 2, availableFieldTypes);

      expect(html).toContain('id="editor_field_2"');
      expect(html).toContain(
        'class="js-field-content wp-editor-area zippio-form-field__editor"',
      );
      expect(html).toContain('<textarea id="editor_field_2"');
      expect(html).toContain('<p>Hello</p></textarea>');
    });

    it('renders empty textarea content when saved content is missing', () => {
      const html = buildFieldHtml('editor', {}, 1, availableFieldTypes);

      expect(html).toContain(
        '<textarea id="editor_field_1" class="js-field-content wp-editor-area zippio-form-field__editor"></textarea>',
      );
    });

    it('does not render standard field row controls for editor fields', () => {
      const html = buildFieldHtml('editor', { content: '<p>Hi</p>' }, 1, availableFieldTypes);

      expect(html).not.toContain('zippio-form-field__row');
      expect(html).not.toContain('js-field-variable');
      expect(html).not.toContain('js-field-label');
      expect(html).not.toContain('js-field-placeholder');
      expect(html).not.toContain('js-field-required');
    });

    it('renders the editor usage note', () => {
      const html = buildFieldHtml('editor', {}, 1, availableFieldTypes);

      expect(html).toContain('class="zippio-form-field__note"');
      expect(html).toContain('WordPress rich text editor');
    });

    it('nests js-editor-container inside the --full group wrapper', () => {
      const html = buildFieldHtml('editor', { content: 'Body' }, 4, availableFieldTypes);

      expect(html).toContain(
        '<div class="zippio-form-field__group zippio-form-field__group--full">' +
          '<div class="js-editor-container" data-editor-id="editor_field_4">',
      );
    });
  });

  describe('booking controls', () => {
    it('renders no same-day checkbox on date fields', () => {
      const html = buildFieldHtml(
        'date',
        { variable: 'preferred_date', label: 'Preferred Date', no_same_day: true },
        1,
        availableFieldTypes,
      );

      expect(html).toContain('class="js-field-no-same-day"');
      expect(html).toContain('No same-day bookings');
      expect(html).toContain('checked');
    });

    it('renders minimum notice input on time fields', () => {
      const html = buildFieldHtml(
        'time',
        {
          variable: 'preferred_time',
          label: 'Preferred Time',
          minimum_notice_hours: 4,
          options: [{ value: '09:00', note: '' }],
        },
        1,
        availableFieldTypes,
      );

      expect(html).toContain('class="js-field-minimum-notice-hours"');
      expect(html).toContain('Minimum notice (hours)');
      expect(html).toContain('value="4"');
      expect(html).toContain('class="js-field-date-variable"');
      expect(html).toContain('js-field-time-format');
      expect(html).toContain('12-hour (AM/PM)');
      expect(html).toContain('js-option-time-clock');
      expect(html).toContain('js-option-time-period');
    });
  });

  describe('phone fields', () => {
    it('renders country select for phone fields', () => {
      const html = buildFieldHtml(
        'phone',
        { variable: 'phone', label: 'Phone', phone_country: 'ru' },
        1,
        availableFieldTypes,
      );

      expect(html).toContain('class="js-field-phone-country');
      expect(html).toContain('value="ru" selected');
      expect(html).toContain('Russian Federation');
    });
  });

  describe('text fields', () => {
    it('does not use the --full group modifier', () => {
      const html = buildFieldHtml(
        'text',
        { variable: 'name', label: 'Name', placeholder: 'Your name' },
        1,
        availableFieldTypes,
      );

      expect(html).not.toContain('zippio-form-field__group--full');
    });

    it('still renders placeholder input for text fields', () => {
      const html = buildFieldHtml(
        'text',
        { variable: 'name', label: 'Name', placeholder: 'Your name' },
        1,
        availableFieldTypes,
      );

      expect(html).toContain('class="js-field-variable');
      expect(html).toContain('class="js-field-placeholder');
      expect(html).toContain('value="Your name"');
    });
  });
});
