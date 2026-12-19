import { createZiaWidgetMarkup } from './markup';
import { sendPluginMessage } from './plugin-boot';
import { readScreenshotFile, type ZiaScreenshotPayload } from './screenshot';
import { sendWebsiteMessage } from './website-boot';
import type { ZiaChatTurn, ZiaWidgetConfig } from './types';

function isComposerEnabled(config: ZiaWidgetConfig): boolean {
  return config.mode === 'website' || config.licensed;
}

export function createZiaWidgetRoot(config: ZiaWidgetConfig): HTMLElement {
  const root = document.createElement('div');
  root.className = 'zippio-zia-root';
  root.innerHTML = createZiaWidgetMarkup(config);
  wireWidget(root, config);
  return root;
}

export function mountZiaWidget(config: ZiaWidgetConfig, target: ParentNode = document.body): HTMLElement {
  const root = createZiaWidgetRoot(config);
  target.append(root);
  return root;
}

export function openZiaWidgetPanel(root: HTMLElement): void {
  const panel = root.querySelector<HTMLElement>('.zippio-zia-panel');
  const launcher = root.querySelector<HTMLButtonElement>('.zippio-zia-launcher');
  if (!panel || !launcher) {
    return;
  }

  panel.classList.remove('zippio-zia-panel--hidden');
  panel.hidden = false;
  launcher.setAttribute('aria-expanded', 'true');
}

function wireWidget(root: HTMLElement, config: ZiaWidgetConfig): void {
  const launcher = root.querySelector<HTMLButtonElement>('.zippio-zia-launcher');
  const panel = root.querySelector<HTMLElement>('.zippio-zia-panel');
  const close = root.querySelector<HTMLButtonElement>('.zippio-zia-panel__close');
  const transcript = root.querySelector<HTMLElement>('.zippio-zia-transcript');
  const input = root.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input');
  const send = root.querySelector<HTMLButtonElement>('.zippio-zia-composer__send');
  const attach = root.querySelector<HTMLButtonElement>('.zippio-zia-composer__attach');
  const fileInput = root.querySelector<HTMLInputElement>('.zippio-zia-composer__file');
  const licenseNotice = root.querySelector<HTMLElement>('.zippio-zia-license-notice');

  if (!launcher || !panel || !close || !transcript || !input || !send || !attach || !fileInput || !licenseNotice) {
    return;
  }

  const history: ZiaChatTurn[] = [];
  let sending = false;
  let pendingScreenshot: ZiaScreenshotPayload | null = null;

  if (config.mode === 'plugin' && !config.licensed) {
    licenseNotice.textContent = config.labels.licenseRequired;
    licenseNotice.hidden = false;
    licenseNotice.classList.remove('zippio-zia-license-notice--hidden');
  } else {
    licenseNotice.hidden = true;
    licenseNotice.classList.add('zippio-zia-license-notice--hidden');
  }

  const setOpen = (open: boolean): void => {
    panel.classList.toggle('zippio-zia-panel--hidden', !open);
    panel.hidden = !open;
    launcher.setAttribute('aria-expanded', open ? 'true' : 'false');
  };

  launcher.addEventListener('click', () => {
    setOpen(panel.hidden);
  });

  close.addEventListener('click', () => {
    setOpen(false);
  });

  const appendMessage = (role: ZiaChatTurn['role'], content: string): void => {
    const item = document.createElement('article');
    item.className = `zippio-zia-message zippio-zia-message--${role}`;

    if (role === 'assistant') {
      const photo = document.createElement('img');
      photo.className = 'zippio-zia-message__photo';
      photo.src = config.photoUrl;
      photo.alt = '';
      photo.width = 32;
      photo.height = 32;
      photo.decoding = 'async';
      item.append(photo);
    }

    const body = document.createElement('div');
    body.className = 'zippio-zia-message__body';
    body.textContent = content;
    item.append(body);
    transcript.append(item);
    transcript.scrollTop = transcript.scrollHeight;
  };

  attach.addEventListener('click', () => {
    if (!isComposerEnabled(config) || sending) {
      return;
    }

    fileInput.click();
  });

  fileInput.addEventListener('change', () => {
    const file = fileInput.files?.[0] ?? null;
    fileInput.value = '';
    if (file === null) {
      return;
    }

    void (async () => {
      try {
        pendingScreenshot = await readScreenshotFile(file);
        attach.setAttribute('data-attached', 'true');
        attach.title = config.labels.screenshotAttached;
      } catch {
        pendingScreenshot = null;
        attach.removeAttribute('data-attached');
        attach.title = '';
        appendMessage('assistant', config.labels.screenshotInvalid);
      }
    })();
  });

  const submit = async (): Promise<void> => {
    if (!isComposerEnabled(config) || sending) {
      return;
    }

    const text = input.value.trim();
    const screenshot = pendingScreenshot;
    if (text === '' && screenshot === null) {
      return;
    }

    sending = true;
    send.disabled = true;
    send.textContent = config.labels.sending;
    input.disabled = true;
    attach.disabled = true;

    const userLine = text !== '' ? text : config.labels.screenshotAttached;
    appendMessage('user', screenshot !== null && text !== '' ? `${text} (${config.labels.screenshotAttached})` : userLine);
    history.push({ role: 'user', content: userLine });
    input.value = '';
    pendingScreenshot = null;
    attach.removeAttribute('data-attached');
    attach.title = '';

    try {
      const reply =
        config.mode === 'website'
          ? await sendWebsiteMessage(config, text, history.slice(0, -1), screenshot)
          : await sendPluginMessage(config, text, history.slice(0, -1), screenshot);
      appendMessage('assistant', reply);
      history.push({ role: 'assistant', content: reply });
    } catch (error) {
      const message = error instanceof Error ? error.message : config.labels.errorGeneric;
      appendMessage('assistant', message);
    } finally {
      sending = false;
      send.disabled = false;
      send.textContent = config.labels.send;
      attach.disabled = !isComposerEnabled(config);
      input.disabled = false;
      input.focus();
    }
  };

  send.addEventListener('click', () => {
    void submit();
  });

  input.addEventListener('keydown', (event) => {
    if (event.key === 'Enter' && !event.shiftKey) {
      event.preventDefault();
      void submit();
    }
  });
}