import { afterEach, describe, expect, it, vi } from 'vitest';

import { setSubmitButtonLoading, submitForm } from '../submission';

const config = {
  ajax: { url: '/wp-admin/admin-ajax.php', nonce: 'test-nonce' },
  google_recaptcha: { enabled: 0, public_key: '' },
} as ZippioSettings;

function buildForm(): HTMLFormElement {
  document.body.innerHTML = `
    <form class="zippio-form">
      <input type="hidden" name="form_id" value="1" />
      <input type="text" name="name" value="Ada" />
      <button class="zippio-submit" type="submit">Book now</button>
    </form>
  `;
  return document.querySelector('.zippio-form') as HTMLFormElement;
}

describe('setSubmitButtonLoading', () => {
  afterEach(() => {
    document.body.innerHTML = '';
  });

  it('shows a spinner immediately and restores the original label', () => {
    const btn = buildForm().querySelector('.zippio-submit') as HTMLButtonElement;

    setSubmitButtonLoading(btn, true);

    expect(btn.classList.contains('zippio-submit--loading')).toBe(true);
    expect(btn.disabled).toBe(true);
    expect(btn.getAttribute('aria-busy')).toBe('true');
    expect(btn.querySelector('.zippio-spinner')).not.toBeNull();

    setSubmitButtonLoading(btn, false);

    expect(btn.classList.contains('zippio-submit--loading')).toBe(false);
    expect(btn.disabled).toBe(false);
    expect(btn.getAttribute('aria-busy')).toBeNull();
    expect(btn.textContent).toBe('Book now');
  });
});

describe('submitForm', () => {
  afterEach(() => {
    document.body.innerHTML = '';
    vi.unstubAllGlobals();
  });

  it('shows the spinner before the network request resolves', async () => {
    Element.prototype.scrollIntoView = vi.fn();
    const form = buildForm();
    const btn = form.querySelector('.zippio-submit') as HTMLButtonElement;
    let spinnerVisibleDuringFetch = false;

    vi.stubGlobal(
      'fetch',
      vi.fn(async () => {
        spinnerVisibleDuringFetch = btn.querySelector('.zippio-spinner') !== null;
        return {
          text: async () => JSON.stringify({ success: true, data: { message: 'Done' } }),
        };
      }),
    );

    await submitForm(form, btn, config);

    expect(spinnerVisibleDuringFetch).toBe(true);
    expect(btn.textContent).toBe('Book now');
    expect(form.querySelector('.zippio-message--success')?.textContent).toBe('Done');
  });
});