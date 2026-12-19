import { beforeEach, describe, expect, it } from 'vitest';
import { initFormEditorToggles, initVariableTags, updateVariableTags } from '../form-editor-page';

describe('initFormEditorToggles', () => {
  beforeEach(() => {
    document.body.innerHTML = `
      <input type="checkbox" id="email_enabled" checked />
      <div class="js-email-settings zippio-hidden"></div>
      <input type="checkbox" id="customer_email_enabled" />
      <div class="js-customer-email-settings"></div>
      <input type="checkbox" id="servicem8_enabled" />
      <table id="servicem8-table"></table>
      <div class="zippio-hidden" id="servicem8-settings"></div>
    `;
  });

  it('shows email settings when the checkbox is enabled', () => {
    initFormEditorToggles();

    expect(document.querySelector('.js-email-settings')?.classList.contains('zippio-hidden')).toBe(false);
    expect(document.querySelector('.js-customer-email-settings')?.classList.contains('zippio-hidden')).toBe(true);
    expect(document.querySelector('#servicem8-settings')?.classList.contains('zippio-hidden')).toBe(true);
  });
});

describe('updateVariableTags', () => {
  beforeEach(() => {
    document.body.innerHTML = `
      <div class="js-sortable-fields">
        <div class="js-form-field">
          <input class="js-field-variable" value="customer_name" />
        </div>
      </div>
      <div class="js-available-variables"></div>
      <textarea id="message"></textarea>
    `;
  });

  it('renders variable tags from field variables', () => {
    updateVariableTags();

    const tag = document.querySelector<HTMLElement>('.js-variable-tag');
    expect(tag?.textContent).toBe('[customer_name]');
    expect(tag?.getAttribute('data-variable')).toBe('[customer_name]');
  });

  it('inserts the clicked variable into the last focused field', () => {
    initVariableTags();
    updateVariableTags();

    const messageField = document.querySelector<HTMLTextAreaElement>('#message')!;
    messageField.focus();
    messageField.value = 'Hello ';
    messageField.setSelectionRange(6, 6);

    document.querySelector<HTMLElement>('.js-variable-tag')?.click();

    expect(messageField.value).toBe('Hello [customer_name]');
  });
});

describe('initVariableTags with static kbd tags', () => {
  beforeEach(() => {
    document.body.innerHTML = `
      <div id="wizard">
        <span class="js-available-variables">
          <kbd>[customer_name]</kbd>
          <kbd>[email]</kbd>
        </span>
        <input type="text" id="subject" value="" />
      </div>
    `;
  });

  it('binds server-rendered kbd tags when no form builder is present', () => {
    initVariableTags(document.getElementById('wizard'));

    const subject = document.querySelector<HTMLInputElement>('#subject')!;
    subject.focus();
    subject.value = 'Hi ';

    document.querySelector<HTMLElement>('.js-available-variables kbd')?.click();

    expect(subject.value).toBe('Hi [customer_name]');
  });
});
