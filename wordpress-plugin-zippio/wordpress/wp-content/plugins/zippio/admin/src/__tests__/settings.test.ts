import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { initSecretFields, initSettingsPage } from '../settings';

function setAdminConfig(): void {
  (globalThis as typeof globalThis & { zippioAdmin: unknown }).zippioAdmin = {
    ajaxUrl: '/wp-admin/admin-ajax.php',
    nonces: {
      loadJobStaffs: 'staff-nonce',
      loadJobCategories: 'category-nonce',
    },
  };
}

describe('initSecretFields', () => {
  beforeEach(() => {
    document.body.innerHTML = `
      <form class="zippio-form">
        <div class="zippio-secret-field">
          <input
            type="text"
            class="js-secret-field-input"
            name="secret"
            value="*****"
            data-secret-value="hello"
            data-masked-value="*****"
            data-masked="true"
            data-modified="false"
          />
          <button type="button" class="js-secret-field-toggle" aria-pressed="false">
            <span class="dashicons dashicons-visibility"></span>
          </button>
        </div>
      </form>
    `;
  });

  it('reveals the secret value when the toggle is clicked', () => {
    initSecretFields();

    const input = document.querySelector<HTMLInputElement>('.js-secret-field-input');
    const toggle = document.querySelector<HTMLButtonElement>('.js-secret-field-toggle');
    const icon = toggle?.querySelector('.dashicons');

    toggle?.click();

    expect(input?.value).toBe('hello');
    expect(input?.dataset.masked).toBe('false');
    expect(toggle?.getAttribute('aria-pressed')).toBe('true');
    expect(icon?.classList.contains('dashicons-hidden')).toBe(true);
  });

  it('masks the secret value when the toggle is clicked again', () => {
    initSecretFields();

    const input = document.querySelector<HTMLInputElement>('.js-secret-field-input');
    const toggle = document.querySelector<HTMLButtonElement>('.js-secret-field-toggle');

    toggle?.click();
    toggle?.click();

    expect(input?.value).toBe('*****');
    expect(input?.dataset.masked).toBe('true');
    expect(toggle?.getAttribute('aria-pressed')).toBe('false');
  });

  it('clears unchanged secret fields on submit', () => {
    initSecretFields();

    const form = document.querySelector<HTMLFormElement>('.zippio-form');
    const input = document.querySelector<HTMLInputElement>('.js-secret-field-input');

    form?.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));

    expect(input?.value).toBe('');
  });
});

describe('initSettingsPage', () => {
  beforeEach(() => {
    document.body.innerHTML = `
      <button type="button" id="load-job-staffs">Load Staffs</button>
      <span id="load-staffs-status"></span>
      <div id="job-staffs-list"></div>
      <button type="button" id="load-job-categories">Load Categories</button>
      <span id="load-categories-status"></span>
      <div id="job-categories-list"></div>
    `;
    setAdminConfig();
  });

  afterEach(() => {
    vi.restoreAllMocks();
    delete (globalThis as typeof globalThis & { zippioAdmin?: unknown }).zippioAdmin;
  });

  it('loads staffs and renders the response list', async () => {
    const fetchMock = vi.spyOn(globalThis, 'fetch').mockResolvedValue({
      json: async () => ({
        success: true,
        data: [{ first: 'Jane', last: 'Doe' }],
      }),
    } as Response);

    initSettingsPage();
    document.querySelector<HTMLButtonElement>('#load-job-staffs')?.click();

    await vi.waitFor(() => {
      expect(document.querySelector('#job-staffs-list .zippio-data-list__item')?.textContent).toBe('Jane Doe');
    });

    expect(fetchMock).toHaveBeenCalledWith(
      '/wp-admin/admin-ajax.php',
      expect.objectContaining({
        method: 'POST',
        body: expect.any(URLSearchParams),
      }),
    );
    expect(document.querySelector('#load-staffs-status')?.textContent).toContain('Staffs loaded successfully');
  });

  it('shows an error when the categories request fails', async () => {
    vi.spyOn(globalThis, 'fetch').mockRejectedValue(new Error('network error'));

    initSettingsPage();
    document.querySelector<HTMLButtonElement>('#load-job-categories')?.click();

    await vi.waitFor(() => {
      expect(document.querySelector('#load-categories-status')?.textContent).toBe('Request failed');
    });
  });
});
