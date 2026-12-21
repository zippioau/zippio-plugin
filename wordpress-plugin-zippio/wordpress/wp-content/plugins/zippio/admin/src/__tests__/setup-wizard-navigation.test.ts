import { afterEach, describe, expect, it } from 'vitest';
import { getFormActionUrl, getFormSubmitMethod } from '../setup-wizard-navigation';

describe('getFormActionUrl', () => {
  afterEach(() => {
    document.body.innerHTML = '';
  });

  it('reads the action attribute when the form has an input named action', () => {
    document.body.innerHTML = `
      <form
        id="wizard-form"
        method="post"
        action="/wp-admin/admin-post.php"
      >
        <input type="hidden" name="action" value="zippio_wizard_advance_step" />
      </form>
    `;

    const form = document.querySelector<HTMLFormElement>('#wizard-form')!;
    expect(getFormActionUrl(form)).toBe(`${window.location.origin}/wp-admin/admin-post.php`);
    expect(getFormSubmitMethod(form)).toBe('POST');
  });
});