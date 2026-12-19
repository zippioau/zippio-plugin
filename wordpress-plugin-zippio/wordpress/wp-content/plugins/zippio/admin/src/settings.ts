import type { ZippioAdminConfig } from './admin-config';
import { escapeHtml, qsa, qs } from './dom';

function maskSecretValue(value: string): string {
  return '*'.repeat(value.length);
}

function setSecretToggleIcon(toggle: HTMLButtonElement, masked: boolean): void {
  const icon = toggle.querySelector('.dashicons');
  if (!icon) {
    return;
  }

  icon.classList.toggle('dashicons-visibility', masked);
  icon.classList.toggle('dashicons-hidden', !masked);
}

function isSecretFieldMasked(input: HTMLInputElement): boolean {
  return input.dataset.masked === 'true';
}

function setSecretFieldMasked(input: HTMLInputElement, masked: boolean): void {
  input.dataset.masked = masked ? 'true' : 'false';
}

export function initSecretFields(): void {
  const form = qs<HTMLFormElement>('.zippio-form');

  qsa<HTMLInputElement>('.js-secret-field-input').forEach((input) => {
    const toggle = input.parentElement?.querySelector<HTMLButtonElement>('.js-secret-field-toggle');
    if (!toggle) {
      return;
    }

    toggle.addEventListener('click', () => {
      if (isSecretFieldMasked(input)) {
        input.value = input.dataset.secretValue ?? '';
        setSecretFieldMasked(input, false);
        toggle.setAttribute('aria-pressed', 'true');
        toggle.setAttribute('aria-label', 'Hide value');
        setSecretToggleIcon(toggle, false);
        return;
      }

      if (input.dataset.modified === 'true') {
        const value = input.value;
        input.dataset.secretValue = value;
        input.dataset.maskedValue = maskSecretValue(value);
      }

      input.value = input.dataset.maskedValue ?? '';
      setSecretFieldMasked(input, true);
      toggle.setAttribute('aria-pressed', 'false');
      toggle.setAttribute('aria-label', 'Show value');
      setSecretToggleIcon(toggle, true);
    });

    input.addEventListener('input', () => {
      input.dataset.modified = 'true';
      const value = input.value;
      input.dataset.secretValue = value;
      input.dataset.maskedValue = maskSecretValue(value);
    });
  });

  form?.addEventListener('submit', () => {
    qsa<HTMLInputElement>('.js-secret-field-input').forEach((input) => {
      if (input.dataset.modified !== 'true') {
        input.value = '';
        return;
      }

      input.value = input.dataset.secretValue ?? '';
    });
  });
}

function getAjaxErrorMessage(data: unknown, fallback = 'Unknown error'): string {
  if (typeof data === 'string' && data !== '') {
    return data;
  }

  if (data && typeof data === 'object' && 'message' in data) {
    const message = (data as { message?: string }).message;
    if (typeof message === 'string' && message !== '') {
      return message;
    }
  }

  return fallback;
}

interface AjaxListItem {
  first?: string;
  last?: string;
  name?: string;
}

interface AjaxResponse {
  success: boolean;
  data?: AjaxListItem[] | string;
}

function setStatus(statusEl: HTMLElement, message: string, color: string): void {
  statusEl.textContent = message;
  statusEl.style.color = color;
}

function renderListItems(
  listEl: HTMLElement,
  items: AjaxListItem[],
  renderItem: (item: AjaxListItem) => string,
): void {
  listEl.innerHTML = '';

  if (items.length === 0) {
    return;
  }

  items.forEach((item) => {
    const itemEl = document.createElement('div');
    itemEl.className = 'zippio-data-list__item';
    itemEl.innerHTML = renderItem(item);
    listEl.appendChild(itemEl);
  });
}

async function loadAjaxList(
  config: ZippioAdminConfig,
  action: string,
  nonce: string,
  button: HTMLButtonElement,
  statusEl: HTMLElement,
  listEl: HTMLElement,
  options: {
    emptyMessage: string;
    successMessage: (count: number) => string;
    renderItem: (item: AjaxListItem) => string;
  },
): Promise<void> {
  button.disabled = true;
  statusEl.textContent = '';

  try {
    const body = new URLSearchParams({
      action,
      nonce,
    });

    const response = await fetch(config.ajaxUrl, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
      },
      body,
    });

    const payload = (await response.json()) as AjaxResponse;

    if (payload.success) {
      const items = Array.isArray(payload.data) ? payload.data : [];
      renderListItems(listEl, items, options.renderItem);

      if (items.length > 0) {
        setStatus(statusEl, options.successMessage(items.length), 'green');
      } else {
        statusEl.innerHTML = options.emptyMessage;
        statusEl.style.color = 'orange';
      }
    } else {
      const errorMessage = getAjaxErrorMessage(payload.data, 'Unknown error');
      setStatus(statusEl, `Error: ${errorMessage}`, 'red');
    }
  } catch {
    setStatus(statusEl, 'Request failed', 'red');
  } finally {
    button.disabled = false;
  }
}

export function initSettingsPage(): void {
  initSecretFields();

  const tab = new URLSearchParams(window.location.search).get('tab');
  if (tab) {
    document.querySelector<HTMLElement>(`.js-tab-button[data-tab="${tab}"]`)?.click();
  }

  if (typeof zippioAdmin === 'undefined') {
    return;
  }

  const loadStaffsButton = qs<HTMLButtonElement>('#load-job-staffs');
  const loadCategoriesButton = qs<HTMLButtonElement>('#load-job-categories');

  if (!loadStaffsButton && !loadCategoriesButton) {
    return;
  }

  const config = zippioAdmin;

  loadStaffsButton?.addEventListener('click', () => {
    const statusEl = qs<HTMLElement>('#load-staffs-status');
    const listEl = qs<HTMLElement>('#job-staffs-list');

    if (!statusEl || !listEl) {
      return;
    }

    void loadAjaxList(
      config,
      'zippio_servicem8_load_job_staffs',
      config.nonces.loadJobStaffs,
      loadStaffsButton,
      statusEl,
      listEl,
      {
        emptyMessage: 'No staffs found',
        successMessage: (count) => `Staffs loaded successfully (${count} found)`,
        renderItem: (staff) => `${escapeHtml(staff.first ?? '')} ${escapeHtml(staff.last ?? '')}`,
      },
    );
  });

  loadCategoriesButton?.addEventListener('click', () => {
    const statusEl = qs<HTMLElement>('#load-categories-status');
    const listEl = qs<HTMLElement>('#job-categories-list');

    if (!statusEl || !listEl) {
      return;
    }

    void loadAjaxList(
      config,
      'zippio_servicem8_load_job_categories',
      config.nonces.loadJobCategories,
      loadCategoriesButton,
      statusEl,
      listEl,
      {
        emptyMessage: 'No categories found',
        successMessage: (count) => `Categories loaded successfully (${count} found)`,
        renderItem: (category) => escapeHtml(category.name ?? ''),
      },
    );
  });
}
