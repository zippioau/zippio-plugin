import { createZiaWidgetMarkup } from './markup';
import { markAfterSetupIntroPlayed, markWaitlistOfferClosed, sendPluginMessage } from './plugin-boot';
import { readScreenshotFile, type ZiaScreenshotPayload } from './screenshot';
import {
  isWebsiteQuoteOfferClosed,
  markWebsiteQuoteOfferClosed,
  sendWebsiteMessage,
} from './website-boot';
import { submitWebsiteQuote } from './quote-handoff';
import { submitPluginWaitlist } from './waitlist-handoff';
import type { ZiaChatTurn, ZiaHandoff, ZiaPluginConfig, ZiaWidgetConfig } from './types';

const ZIA_PANEL_OPEN_EVENT = 'zippio-zia-panel-open';
const AFTER_SETUP_INTRO_STORAGE_KEY = 'zippio_zia_after_setup_intro_v1';

function swallowStorageError(error: unknown): void {
  if (error instanceof DOMException && error.name.length > 0) {
    return;
  }
}

function isAfterSetupIntroStoredLocally(): boolean {
  try {
    return window.localStorage.getItem(AFTER_SETUP_INTRO_STORAGE_KEY) === '1';
  } catch (storageReadError) {
    swallowStorageError(storageReadError);
    return false;
  }
}

function storeAfterSetupIntroPlayedLocally(): void {
  try {
    window.localStorage.setItem(AFTER_SETUP_INTRO_STORAGE_KEY, '1');
  } catch (storageWriteError) {
    swallowStorageError(storageWriteError);
  }
}

function isComposerEnabled(config: ZiaWidgetConfig): boolean {
  return config.mode === 'website' || config.licensed;
}

function isPublicHttpUrl(url: string): boolean {
  if (url.trim() === '') {
    return false;
  }

  try {
    const protocol = new URL(url).protocol;
    return protocol === 'http:' || protocol === 'https:';
  } catch {
    return false;
  }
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

  const wasHidden = panel.hidden;
  panel.classList.remove('zippio-zia-panel--hidden');
  panel.hidden = false;
  launcher.setAttribute('aria-expanded', 'true');
  if (wasHidden) {
    root.dispatchEvent(new CustomEvent(ZIA_PANEL_OPEN_EVENT));
  }
}

function wireWidget(root: HTMLElement, config: ZiaWidgetConfig): void {
  const launcher = root.querySelector<HTMLButtonElement>('.zippio-zia-launcher');
  const panel = root.querySelector<HTMLElement>('.zippio-zia-panel');
  const close = root.querySelector<HTMLButtonElement>('.zippio-zia-panel__close');
  const panelBody = root.querySelector<HTMLElement>('.zippio-zia-panel__body');
  const transcript = root.querySelector<HTMLElement>('.zippio-zia-transcript');
  const input = root.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input');
  const send = root.querySelector<HTMLButtonElement>('.zippio-zia-composer__send');
  const attach = root.querySelector<HTMLButtonElement>('.zippio-zia-composer__attach');
  const fileInput = root.querySelector<HTMLInputElement>('.zippio-zia-composer__file');
  const attachmentPreviews = root.querySelector<HTMLElement>('.zippio-zia-composer__previews');
  const needHelp = root.querySelector<HTMLButtonElement>('.zippio-zia-need-help');
  const licenseNotice = root.querySelector<HTMLElement>('.zippio-zia-license-notice');
  const waitlistForm = root.querySelector<HTMLFormElement>('.zippio-zia-waitlist');
  const registerInterest = root.querySelector<HTMLButtonElement>('.zippio-zia-actions__register');
  const waitlistName = root.querySelector<HTMLInputElement>('.zippio-zia-waitlist__name');
  const waitlistBusiness = root.querySelector<HTMLInputElement>('.zippio-zia-waitlist__business');
  const waitlistEmail = root.querySelector<HTMLInputElement>('.zippio-zia-waitlist__email');
  const waitlistPhone = root.querySelector<HTMLInputElement>('.zippio-zia-waitlist__phone');
  const waitlistWebsite = root.querySelector<HTMLInputElement>('.zippio-zia-waitlist__website');
  const waitlistCancel = root.querySelector<HTMLButtonElement>('.zippio-zia-waitlist__cancel');
  const waitlistSubmit = root.querySelector<HTMLButtonElement>('.zippio-zia-waitlist__submit');
  const composer = root.querySelector<HTMLElement>('.zippio-zia-composer');
  const actionsFooter = root.querySelector<HTMLElement>('.zippio-zia-actions');
  const quoteForm = root.querySelector<HTMLFormElement>('.zippio-zia-quote');
  const quoteYes = root.querySelector<HTMLButtonElement>('.zippio-zia-actions__quote');
  const quoteNo = root.querySelector<HTMLButtonElement>('.zippio-zia-actions__quote-no');
  const quoteName = root.querySelector<HTMLInputElement>('.zippio-zia-quote__name');
  const quoteBusiness = root.querySelector<HTMLInputElement>('.zippio-zia-quote__business');
  const quoteEmail = root.querySelector<HTMLInputElement>('.zippio-zia-quote__email');
  const quotePhone = root.querySelector<HTMLInputElement>('.zippio-zia-quote__phone');
  const quoteWebsite = root.querySelector<HTMLInputElement>('.zippio-zia-quote__website');
  const quoteCancel = root.querySelector<HTMLButtonElement>('.zippio-zia-quote__cancel');
  const quoteSubmit = root.querySelector<HTMLButtonElement>('.zippio-zia-quote__submit');
  const installLink = root.querySelector<HTMLAnchorElement>('.zippio-zia-actions__install');

  if (
    !launcher ||
    !panel ||
    !close ||
    !panelBody ||
    !transcript ||
    !input ||
    !send ||
    !attach ||
    !fileInput ||
    !attachmentPreviews ||
    !needHelp ||
    !licenseNotice ||
    !waitlistForm ||
    !registerInterest ||
    !waitlistName ||
    !waitlistBusiness ||
    !waitlistEmail ||
    !waitlistPhone ||
    !waitlistWebsite ||
    !waitlistCancel ||
    !waitlistSubmit ||
    !composer ||
    !actionsFooter ||
    !quoteForm ||
    !quoteYes ||
    !quoteNo ||
    !quoteName ||
    !quoteBusiness ||
    !quoteEmail ||
    !quotePhone ||
    !quoteWebsite ||
    !quoteCancel ||
    !quoteSubmit ||
    !installLink
  ) {
    return;
  }

  const showInstallAction = isPublicHttpUrl(config.installUrl);
  installLink.hidden = !showInstallAction;
  installLink.classList.toggle('zippio-zia-actions__install--hidden', !showInstallAction);

  let waitlistOfferClosedSession =
    config.mode === 'plugin' ? config.waitlistOfferClosed : false;
  const afterSetupIntroSeenOnClient =
    config.mode === 'plugin' && (config.afterSetupIntroPlayed || isAfterSetupIntroStoredLocally());
  const restoreWaitlistOfferOnMount =
    config.mode === 'plugin' &&
    config.licensed &&
    config.shellMode === 'after_setup' &&
    !waitlistOfferClosedSession &&
    afterSetupIntroSeenOnClient;
  let waitlistOfferOpenSession = restoreWaitlistOfferOnMount;
  let websiteQuoteOfferOpenSession = false;
  let dismissWaitlistOfferOnPanelClose = false;

  const isWebsiteQuoteOfferOpen = (): boolean =>
    config.mode === 'website' &&
    websiteQuoteOfferOpenSession &&
    !isWebsiteQuoteOfferClosed(config.visitorId);

  const isPluginWaitlistOfferOpen = (): boolean =>
    config.mode === 'plugin' &&
    config.licensed &&
    config.shellMode === 'after_setup' &&
    !waitlistOfferClosedSession;

  const closePluginWaitlistOffer = (): void => {
    if (config.mode !== 'plugin' || waitlistOfferClosedSession) {
      return;
    }

    waitlistOfferClosedSession = true;
    waitlistOfferOpenSession = false;
    dismissWaitlistOfferOnPanelClose = false;
    applyHandoff(null);
    void markWaitlistOfferClosed(config);
  };

  const setActionButtonVisible = (button: HTMLButtonElement, visible: boolean, hiddenClass: string): void => {
    button.hidden = !visible;
    button.classList.toggle(hiddenClass, !visible);
  };

  const applyHandoff = (handoff: ZiaHandoff | null): void => {
    setActionButtonVisible(registerInterest, false, 'zippio-zia-actions__register--hidden');
    setActionButtonVisible(quoteYes, false, 'zippio-zia-actions__quote--hidden');
    setActionButtonVisible(quoteNo, false, 'zippio-zia-actions__quote-no--hidden');

    if (handoff === 'waitlist' && isPluginWaitlistOfferOpen()) {
      waitlistOfferOpenSession = true;
    }

    if (isPluginWaitlistOfferOpen() && waitlistOfferOpenSession) {
      setActionButtonVisible(registerInterest, true, 'zippio-zia-actions__register--hidden');
    }

    if (handoff === 'website_quote' && config.mode === 'website' && !isWebsiteQuoteOfferClosed(config.visitorId)) {
      websiteQuoteOfferOpenSession = true;
    }

    if (isWebsiteQuoteOfferOpen()) {
      setActionButtonVisible(quoteYes, true, 'zippio-zia-actions__quote--hidden');
      setActionButtonVisible(quoteNo, true, 'zippio-zia-actions__quote-no--hidden');
    }
  };

  applyHandoff(null);

  const history: ZiaChatTurn[] = [];
  let firstOpenShownThisSession = false;
  let sending = false;
  type PendingAttachment = {
    id: string;
    payload: ZiaScreenshotPayload;
    previewUrl: string;
  };
  let pendingAttachments: PendingAttachment[] = [];
  let attachmentIdCounter = 0;

  const clearPendingAttachments = (): void => {
    for (const attachment of pendingAttachments) {
      URL.revokeObjectURL(attachment.previewUrl);
    }
    pendingAttachments = [];
    attachmentPreviews.replaceChildren();
    attachmentPreviews.hidden = true;
    attachmentPreviews.classList.add('zippio-zia-composer__previews--hidden');
  };

  const renderAttachmentPreviews = (): void => {
    attachmentPreviews.replaceChildren();
    if (pendingAttachments.length === 0) {
      attachmentPreviews.hidden = true;
      attachmentPreviews.classList.add('zippio-zia-composer__previews--hidden');
      return;
    }

    attachmentPreviews.hidden = false;
    attachmentPreviews.classList.remove('zippio-zia-composer__previews--hidden');
    for (const attachment of pendingAttachments) {
      const item = document.createElement('figure');
      item.className = 'zippio-zia-composer__preview';
      item.dataset.attachmentId = attachment.id;

      const image = document.createElement('img');
      image.className = 'zippio-zia-composer__preview-img';
      image.src = attachment.previewUrl;
      image.alt = '';
      image.decoding = 'async';
      item.append(image);

      const remove = document.createElement('button');
      remove.type = 'button';
      remove.className = 'zippio-zia-composer__preview-remove';
      remove.setAttribute('aria-label', 'Remove attachment');
      remove.textContent = '×';
      remove.disabled = sending;
      remove.addEventListener('click', () => {
        if (sending) {
          return;
        }
        const index = pendingAttachments.findIndex((entry) => entry.id === attachment.id);
        if (index === -1) {
          return;
        }
        URL.revokeObjectURL(pendingAttachments[index]?.previewUrl ?? '');
        pendingAttachments.splice(index, 1);
        renderAttachmentPreviews();
      });
      item.append(remove);

      attachmentPreviews.append(item);
    }
  };

  if (config.mode === 'plugin' && !config.licensed) {
    licenseNotice.textContent = config.labels.licenseRequired;
    licenseNotice.hidden = false;
    licenseNotice.classList.remove('zippio-zia-license-notice--hidden');
  } else {
    licenseNotice.hidden = true;
    licenseNotice.classList.add('zippio-zia-license-notice--hidden');
  }

  const maybeShowFirstOpenInstruction = (): void => {
    if (firstOpenShownThisSession) {
      return;
    }

    if (!isComposerEnabled(config)) {
      return;
    }

    if (config.mode === 'plugin' && config.shellMode !== 'setup') {
      return;
    }

    if (transcript.querySelectorAll('.zippio-zia-message').length > 0) {
      return;
    }

    const line = config.firstOpenLine.trim();
    if (line === '') {
      return;
    }

    appendMessage('assistant', line);
    firstOpenShownThisSession = true;
  };

  const setOpen = (open: boolean): void => {
    const wasOpen = !panel.hidden;
    panel.classList.toggle('zippio-zia-panel--hidden', !open);
    panel.hidden = !open;
    launcher.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open && !wasOpen) {
      maybeShowFirstOpenInstruction();
    }
  };

  root.addEventListener(ZIA_PANEL_OPEN_EVENT, () => {
    maybeShowFirstOpenInstruction();
  });

  const afterSetupMode = config.mode === 'plugin' && config.shellMode === 'after_setup';

  const setCollapsedAfterSetupChrome = (): void => {
    launcher.hidden = true;
    launcher.classList.add('zippio-zia-launcher--hidden');
    needHelp.hidden = false;
    needHelp.classList.remove('zippio-zia-need-help--hidden');
  };

  const setSetupChrome = (): void => {
    launcher.hidden = false;
    launcher.classList.remove('zippio-zia-launcher--hidden');
    needHelp.hidden = true;
    needHelp.classList.add('zippio-zia-need-help--hidden');
  };

  if (afterSetupMode) {
    setCollapsedAfterSetupChrome();
  } else {
    setSetupChrome();
  }

  launcher.addEventListener('click', () => {
    setOpen(panel.hidden);
  });

  needHelp.addEventListener('click', () => {
    setOpen(true);
  });

  close.addEventListener('click', () => {
    if (dismissWaitlistOfferOnPanelClose && waitlistForm.hidden) {
      closePluginWaitlistOffer();
    }
    setOpen(false);
    if (afterSetupMode) {
      setCollapsedAfterSetupChrome();
    }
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
    body.className =
      role === 'user' ? 'zippio-zia-message__body zippio-zia-message__body--user' : 'zippio-zia-message__body';
    body.textContent = content;
    item.append(body);
    transcript.append(item);
    panelBody.scrollTop = panelBody.scrollHeight;
  };

  const maybeShowAfterSetupIntro = (pluginConfig: ZiaPluginConfig): void => {
    if (!afterSetupMode) {
      return;
    }

    const playedOnServer = pluginConfig.afterSetupIntroPlayed;
    const playedLocally = isAfterSetupIntroStoredLocally();
    if (playedOnServer || playedLocally) {
      if (!playedOnServer && playedLocally && pluginConfig.licensed) {
        void markAfterSetupIntroPlayed(pluginConfig);
      }
      return;
    }

    storeAfterSetupIntroPlayedLocally();
    setOpen(true);
    appendMessage('assistant', pluginConfig.afterSetupIntro.congratulations);
    appendMessage('assistant', pluginConfig.afterSetupIntro.waitlist_mention);
    applyHandoff('waitlist');
    if (isPluginWaitlistOfferOpen()) {
      dismissWaitlistOfferOnPanelClose = true;
    }
    setOpen(false);
    setCollapsedAfterSetupChrome();
    void markAfterSetupIntroPlayed(pluginConfig);
  };

  if (config.mode === 'plugin') {
    maybeShowAfterSetupIntro(config);
  }

  attach.addEventListener('click', () => {
    if (!isComposerEnabled(config) || sending) {
      return;
    }

    fileInput.click();
  });

  fileInput.addEventListener('change', () => {
    const files = fileInput.files ? [...fileInput.files] : [];
    fileInput.value = '';
    if (files.length === 0) {
      return;
    }

    void (async () => {
      for (const file of files) {
        try {
          const payload = await readScreenshotFile(file);
          const previewUrl = URL.createObjectURL(file);
          attachmentIdCounter += 1;
          pendingAttachments.push({
            id: `attachment-${attachmentIdCounter}`,
            payload,
            previewUrl,
          });
        } catch {
          appendMessage('assistant', config.labels.screenshotInvalid);
        }
      }
      renderAttachmentPreviews();
    })();
  });

  const submit = async (): Promise<void> => {
    if (!isComposerEnabled(config) || sending) {
      return;
    }

    const text = input.value.trim();
    const screenshots = pendingAttachments.map((attachment) => attachment.payload);
    if (text === '' && screenshots.length === 0) {
      return;
    }

    sending = true;
    send.disabled = true;
    send.textContent = config.labels.sending;
    input.disabled = true;
    attach.disabled = true;
    for (const remove of attachmentPreviews.querySelectorAll<HTMLButtonElement>('.zippio-zia-composer__preview-remove')) {
      remove.disabled = true;
    }

    const attachmentNote =
      screenshots.length === 1
        ? config.labels.screenshotAttached
        : screenshots.length > 1
          ? `${screenshots.length} screenshots attached`
          : '';
    const userLine = text !== '' ? text : attachmentNote !== '' ? attachmentNote : config.labels.screenshotAttached;
    const displayLine =
      text !== '' && attachmentNote !== ''
        ? `${text} (${attachmentNote})`
        : userLine;
    appendMessage('user', displayLine);
    history.push({ role: 'user', content: userLine });
    input.value = '';
    clearPendingAttachments();

    try {
      const chatResult =
        config.mode === 'website'
          ? await sendWebsiteMessage(config, text, history.slice(0, -1), screenshots)
          : await sendPluginMessage(config, text, history.slice(0, -1), screenshots);
      appendMessage('assistant', chatResult.reply);
      history.push({ role: 'assistant', content: chatResult.reply });
      applyHandoff(chatResult.handoff);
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

  const setHandoffPanelsOpen = (waitlistOpen: boolean, quoteOpen: boolean): void => {
    waitlistForm.classList.toggle('zippio-zia-waitlist--hidden', !waitlistOpen);
    waitlistForm.hidden = !waitlistOpen;
    quoteForm.classList.toggle('zippio-zia-quote--hidden', !quoteOpen);
    quoteForm.hidden = !quoteOpen;
    const panelOpen = waitlistOpen || quoteOpen;
    composer.hidden = panelOpen;
    composer.classList.toggle('zippio-zia-composer--hidden', panelOpen);
    actionsFooter.hidden = panelOpen;
    actionsFooter.classList.toggle('zippio-zia-actions--hidden', panelOpen);
  };

  registerInterest.addEventListener('click', () => {
    if (!isPluginWaitlistOfferOpen() || sending) {
      return;
    }
    dismissWaitlistOfferOnPanelClose = false;
    setOpen(true);
    setHandoffPanelsOpen(true, false);
  });

  quoteYes.addEventListener('click', () => {
    if (config.mode !== 'website' || sending) {
      return;
    }
    setOpen(true);
    setHandoffPanelsOpen(false, true);
  });

  quoteNo.addEventListener('click', () => {
    if (config.mode !== 'website' || sending) {
      return;
    }
    const tuneUpMessage = showInstallAction
      ? config.labels.websiteQuoteNoTuneUp
      : config.labels.websiteQuoteNoTuneUpWithoutInstall;
    websiteQuoteOfferOpenSession = false;
    applyHandoff(null);
    appendMessage('user', config.labels.websiteQuoteNo);
    history.push({ role: 'user', content: 'No' });
    appendMessage('assistant', tuneUpMessage);
    history.push({ role: 'assistant', content: tuneUpMessage });
    markWebsiteQuoteOfferClosed(config.visitorId);
  });

  waitlistCancel.addEventListener('click', () => {
    setHandoffPanelsOpen(false, false);
    closePluginWaitlistOffer();
  });

  quoteCancel.addEventListener('click', () => {
    setHandoffPanelsOpen(false, false);
  });

  waitlistForm.addEventListener('submit', (event) => {
    event.preventDefault();
    if (!isPluginWaitlistOfferOpen() || sending) {
      return;
    }

    void (async () => {
      sending = true;
      waitlistSubmit.disabled = true;

      try {
        const values = {
          permission: true,
          name: waitlistName.value.trim(),
          business: waitlistBusiness.value.trim(),
          email: waitlistEmail.value.trim(),
          phone: waitlistPhone.value.trim(),
          website: waitlistWebsite.value.trim(),
        };

        const message = await submitPluginWaitlist(config, values);

        waitlistForm.reset();
        setHandoffPanelsOpen(false, false);
        closePluginWaitlistOffer();
        appendMessage('assistant', message);
      } catch (error) {
        const message = error instanceof Error ? error.message : config.labels.errorGeneric;
        appendMessage('assistant', message);
      } finally {
        sending = false;
        waitlistSubmit.disabled = false;
      }
    })();
  });

  quoteForm.addEventListener('submit', (event) => {
    event.preventDefault();
    if (config.mode !== 'website' || sending) {
      return;
    }

    void (async () => {
      sending = true;
      quoteSubmit.disabled = true;

      try {
        const values = {
          name: quoteName.value.trim(),
          business: quoteBusiness.value.trim(),
          email: quoteEmail.value.trim(),
          phone: quotePhone.value.trim(),
          website: quoteWebsite.value.trim(),
        };

        const message = await submitWebsiteQuote(config, values);
        quoteForm.reset();
        setHandoffPanelsOpen(false, false);
        websiteQuoteOfferOpenSession = false;
        markWebsiteQuoteOfferClosed(config.visitorId);
        applyHandoff(null);
        appendMessage('assistant', message);
      } catch (error) {
        const message = error instanceof Error ? error.message : config.labels.errorGeneric;
        appendMessage('assistant', message);
      } finally {
        sending = false;
        quoteSubmit.disabled = false;
      }
    })();
  });
}