import { createZiaWidgetMarkup } from './markup';
import { sendPluginMessage } from './plugin-boot';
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
  const licenseNotice = root.querySelector<HTMLElement>('.zippio-zia-license-notice');

  if (!launcher || !panel || !close || !transcript || !input || !send || !licenseNotice) {
    return;
  }

  const history: ZiaChatTurn[] = [];
  let sending = false;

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

  const submit = async (): Promise<void> => {
    if (!isComposerEnabled(config) || sending) {
      return;
    }

    const text = input.value.trim();
    if (text === '') {
      return;
    }

    sending = true;
    send.disabled = true;
    send.textContent = config.labels.sending;
    input.disabled = true;

    appendMessage('user', text);
    history.push({ role: 'user', content: text });
    input.value = '';

    try {
      const reply =
        config.mode === 'website'
          ? await sendWebsiteMessage(config, text, history.slice(0, -1))
          : await sendPluginMessage(config, text, history.slice(0, -1));
      appendMessage('assistant', reply);
      history.push({ role: 'assistant', content: reply });
    } catch (error) {
      const message = error instanceof Error ? error.message : config.labels.errorGeneric;
      appendMessage('assistant', message);
    } finally {
      sending = false;
      send.disabled = false;
      send.textContent = config.labels.send;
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