import { qs } from './dom';
import { initSetupWizard, type ZippioSetupWizardRuntimeConfig } from './setup-wizard';
import { runWizardStepInits } from './wizard-step-inits';

const WIZARD_AJAX_FIELD = 'zippio_wizard_ajax';

interface WizardAjaxHtmlFragments {
  notices: string;
  progress: string;
  body: string;
  footer: string;
}

interface WizardAjaxPayload {
  step: number;
  url: string;
  scriptInits: string[];
  html: WizardAjaxHtmlFragments;
  localize: Record<string, unknown>;
  exitUrl?: string;
}

interface WizardAjaxEnvelope {
  success: boolean;
  data?: WizardAjaxPayload;
}

type WizardRegion = 'notices' | 'progress' | 'body' | 'footer';

/** WordPress wizard forms include `<input name="action">`, which shadows `form.action`. */
export function getFormActionUrl(form: HTMLFormElement): string {
  const actionAttr = form.getAttribute('action');
  if (!actionAttr) {
    return window.location.href;
  }

  return new URL(actionAttr, window.location.href).href;
}

export function getFormSubmitMethod(form: HTMLFormElement): 'GET' | 'POST' {
  const methodAttr = form.getAttribute('method');

  return (methodAttr ?? 'post').toUpperCase() === 'GET' ? 'GET' : 'POST';
}

function applyLocalizePayload(localize: Record<string, unknown>): void {
  for (const [objectName, data] of Object.entries(localize)) {
    (window as unknown as Record<string, unknown>)[objectName] = data;
  }
}

function parseJsonEnvelope(raw: string): WizardAjaxEnvelope {
  return JSON.parse(raw) as WizardAjaxEnvelope;
}

function isSameOriginUrl(url: string): boolean {
  try {
    const resolved = new URL(url, window.location.href);
    return resolved.origin === window.location.origin;
  } catch {
    return false;
  }
}

function flashFromRedirectUrl(url: string): URLSearchParams {
  try {
    return new URL(url, window.location.href).searchParams;
  } catch {
    return new URLSearchParams();
  }
}

function getWizardRuntimeConfig(): ZippioSetupWizardRuntimeConfig {
  const config = (window as unknown as { zippioSetupWizard?: ZippioSetupWizardRuntimeConfig })
    .zippioSetupWizard;

  if (!config?.ajaxUrl || !config.nonce) {
    throw new Error('Setup wizard AJAX configuration is missing.');
  }

  return config;
}

function appendAjaxFlag(body: FormData): void {
  body.set(WIZARD_AJAX_FIELD, '1');
}

function replaceRegion(root: HTMLElement, region: WizardRegion, html: string): void {
  const target = qs<HTMLElement>(`[data-zippio-wizard-region="${region}"]`, root);
  if (!target) {
    return;
  }

  target.innerHTML = html;
}

function applyWizardPayload(root: HTMLElement, payload: WizardAjaxPayload): void {
  replaceRegion(root, 'notices', payload.html.notices);
  replaceRegion(root, 'progress', payload.html.progress);
  replaceRegion(root, 'body', payload.html.body);
  replaceRegion(root, 'footer', payload.html.footer);

  applyLocalizePayload(payload.localize);

  const runtimeConfig = getWizardRuntimeConfig();
  runtimeConfig.currentStep = payload.step;
  runtimeConfig.scriptInits = payload.scriptInits;

  runWizardStepInits(root, runtimeConfig);
  initSetupWizard();

  window.history.replaceState({}, '', payload.url);
}

async function requestWizardRender(
  root: HTMLElement,
  params: URLSearchParams,
): Promise<WizardAjaxPayload> {
  const config = getWizardRuntimeConfig();
  const query = new URLSearchParams(params);
  query.set('action', 'zippio_setup_wizard_render');
  query.set('nonce', config.nonce ?? '');

  const response = await fetch(`${config.ajaxUrl}?${query.toString()}`, {
    method: 'GET',
    credentials: 'same-origin',
    headers: {
      Accept: 'application/json',
    },
  });

  const envelope = parseJsonEnvelope(await response.text());
  if (!envelope.success || !envelope.data) {
    throw new Error('Wizard render request failed.');
  }

  return envelope.data;
}

async function submitWizardPostForm(root: HTMLElement, form: HTMLFormElement): Promise<void> {
  const body = new FormData(form);
  appendAjaxFlag(body);

  const response = await fetch(getFormActionUrl(form), {
    method: getFormSubmitMethod(form),
    body,
    credentials: 'same-origin',
    redirect: 'manual',
    headers: {
      Accept: 'application/json, text/html',
    },
  });

  const contentType = response.headers.get('Content-Type') ?? '';
  if (contentType.includes('application/json')) {
    const envelope = parseJsonEnvelope(await response.text());
    if (envelope.data?.exitUrl) {
      window.location.assign(envelope.data.exitUrl);
      return;
    }

    if (envelope.success && envelope.data) {
      applyWizardPayload(root, envelope.data);
      return;
    }

    throw new Error('Wizard form submission failed.');
  }

  const location = response.headers.get('Location');
  if (location && isSameOriginUrl(location)) {
    const flash = flashFromRedirectUrl(location);
    const step = flash.get('step') ?? String(getWizardRuntimeConfig().currentStep);
    const payload = await requestWizardRender(
      root,
      new URLSearchParams([
        ['step', step],
        ...Array.from(flash.entries()),
      ]),
    );
    applyWizardPayload(root, payload);
    return;
  }

  throw new Error('Wizard form submission did not return a navigable response.');
}

function formBelongsToWizard(root: HTMLElement, form: HTMLFormElement): boolean {
  if (root.contains(form)) {
    return true;
  }

  const submitter = document.activeElement;
  if (submitter instanceof HTMLButtonElement && submitter.form === form && root.contains(submitter)) {
    return true;
  }

  return false;
}

function setWizardBusy(root: HTMLElement, busy: boolean): void {
  root.classList.toggle('zippio-setup-wizard--busy', busy);
  root.querySelectorAll('button, input, select, textarea, a').forEach((element) => {
    if (busy) {
      element.setAttribute('aria-disabled', 'true');
    } else {
      element.removeAttribute('aria-disabled');
    }
  });
}

export function initSetupWizardNavigation(root: HTMLElement): void {
  if (!root.dataset.zippioWizardSpa) {
    return;
  }

  root.addEventListener('click', (event) => {
    const target = event.target;
    if (!(target instanceof Element)) {
      return;
    }

    const link = target.closest<HTMLAnchorElement>('a.zippio-setup-wizard__progress-link[data-zippio-wizard-step]');
    if (!link || !root.contains(link)) {
      return;
    }

    event.preventDefault();

    const step = link.dataset.zippioWizardStep;
    if (!step) {
      return;
    }

    void (async () => {
      setWizardBusy(root, true);
      try {
        const payload = await requestWizardRender(
          root,
          new URLSearchParams([
            ['step', step],
            ['visit', '1'],
          ]),
        );
        applyWizardPayload(root, payload);
      } finally {
        setWizardBusy(root, false);
      }
    })();
  });

  root.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !formBelongsToWizard(root, form)) {
      return;
    }

    const action = form.getAttribute('data-zippio-wizard-action');
    if (action === 'skip') {
      if (!window.confirm(
        'Skip this step? You can finish the configuration later from Settings or the form editor.',
      )) {
        event.preventDefault();
        return;
      }
    }

    event.preventDefault();

    void (async () => {
      setWizardBusy(root, true);
      try {
        await submitWizardPostForm(root, form);
      } finally {
        setWizardBusy(root, false);
      }
    })();
  });
}