import { createZiaAttachmentStack } from './attachments';
import { createZiaChatSubmit } from './chat-submit';
import { wireZiaHandoffForms } from './handoff-forms';
import { createZiaHandoffController } from './handoff-state';
import {
  applyLicenseNotice,
  createPanelOpenController,
  runAfterSetupIntroIfNeeded,
  wireFirstOpenInstruction,
  wirePluginShellChrome,
} from './plugin-shell';
import { createZiaTranscript } from './widget-transcript';
import { queryZiaWidgetElements } from './widget-dom';
import { ZIA_SCREENSHOT_MAX_COUNT } from './screenshot';
import { formatScreenshotsAttached, isComposerEnabled, isPublicHttpUrl } from './widget-utils';
import type { ZiaChatTurn, ZiaWidgetConfig } from './types';

export function wireWidget(root: HTMLElement, config: ZiaWidgetConfig): void {
  const elements = queryZiaWidgetElements(root);
  if (!elements) {
    return;
  }

  const showInstallAction = isPublicHttpUrl(config.installUrl);
  const showContactAction = config.mode === 'website' && isPublicHttpUrl(config.contactUrl);
  const showWebsitesSeoAction = isPublicHttpUrl(config.websitesSeoUrl);

  const transcriptController = createZiaTranscript(
    elements.transcript,
    elements.panelBody,
    config.labels.assistantTyping,
  );
  const { appendMessage, setTypingVisible } = transcriptController;

  const handoff = createZiaHandoffController(
    config,
    {
      registerInterest: elements.registerInterest,
      websiteQuoteOffer: elements.websiteQuoteOffer,
      installLink: elements.installLink,
      contactLink: elements.contactLink,
      websitesSeoLink: elements.websitesSeoLink,
      supportLink: elements.supportLink,
      waitlistForm: elements.waitlistForm,
      quoteForm: elements.quoteForm,
      actionTemplates: elements.actionTemplates,
      showInstallAction,
      showContactAction,
      showWebsitesSeoAction,
      supportUrl: config.supportUrl,
    },
    transcriptController,
  );

  elements.transcript.addEventListener('click', (event) => {
    const target = event.target;
    if (!(target instanceof Element)) {
      return;
    }

    const installLink = target.closest<HTMLAnchorElement>('.zippio-zia-actions__install:not([hidden])');
    if (installLink) {
      handoff.dismissInstallHandoff(installLink);
      return;
    }

    const websitesLink = target.closest<HTMLAnchorElement>('.zippio-zia-actions__websites:not([hidden])');
    if (websitesLink) {
      handoff.dismissWebsitesSeoHandoff(websitesLink);
    }
  });

  const history: ZiaChatTurn[] = [];
  let sending = false;
  const getSending = (): boolean => sending;
  const setSending = (value: boolean): void => {
    sending = value;
  };

  const attachments = createZiaAttachmentStack(elements.attachmentPreviews, getSending);

  applyLicenseNotice(config, elements.licenseNotice);

  const maybeShowFirstOpenInstruction = wireFirstOpenInstruction(
    root,
    config,
    elements.transcript,
    appendMessage,
  );

  const panelOpen = createPanelOpenController(elements.panel, elements.launcher, maybeShowFirstOpenInstruction);

  const { afterSetupMode, setCollapsedAfterSetupChrome } = wirePluginShellChrome({
    config,
    launcher: elements.launcher,
    needHelp: elements.needHelp,
    close: elements.close,
    panel: elements.panel,
    panelOpen,
    handoff,
  });

  if (config.mode === 'plugin') {
    runAfterSetupIntroIfNeeded({
      config,
      afterSetupMode,
      panelOpen,
      appendMessage,
      handoff,
      setCollapsedAfterSetupChrome,
    });
  }

  const composerEnabled = isComposerEnabled(config);

  elements.attach.addEventListener('click', () => {
    if (!composerEnabled || getSending()) {
      return;
    }

    elements.fileInput.click();
  });

  elements.fileInput.addEventListener('change', () => {
    const files = elements.fileInput.files ? [...elements.fileInput.files] : [];
    elements.fileInput.value = '';
    if (files.length === 0) {
      return;
    }

    void attachments.addFiles(files, {
      onInvalid: () => appendMessage('assistant', config.labels.screenshotInvalid),
      onLimitExceeded: () =>
        appendMessage(
          'assistant',
          formatScreenshotsAttached(config.labels.screenshotTooMany, ZIA_SCREENSHOT_MAX_COUNT),
        ),
    });
  });

  const { submit } = createZiaChatSubmit({
    config,
    input: elements.input,
    send: elements.send,
    attach: elements.attach,
    attachments,
    appendMessage,
    history,
    applyHandoff: handoff.applyHandoff,
    isComposerEnabled: composerEnabled,
    getSending,
    setSending,
    setTypingVisible,
  });

  elements.send.addEventListener('click', () => {
    void submit();
  });

  elements.input.addEventListener('keydown', (event) => {
    if (event.key === 'Enter' && !event.shiftKey) {
      event.preventDefault();
      void submit();
    }
  });

  wireZiaHandoffForms({
    config,
    handoff,
    panelOpen,
    transcript: elements.transcript,
    appendMessage,
    history,
    showInstallAction,
    getSending,
    setSending,
  });
}