import { markWaitlistOfferClosed } from './plugin-boot';
import { isWebsiteQuoteOfferClosed, markWebsiteQuoteOfferClosed } from './website-boot';
import type { ZiaHandoff, ZiaPluginConfig, ZiaWidgetConfig } from './types';
import { isAfterSetupIntroStoredLocally } from './after-setup-intro-storage';
import {
  appendActionGroup,
  cloneVisibleInstallLink,
  cloneVisibleContactLink,
  cloneVisibleQuoteForm,
  cloneVisibleRegisterButton,
  cloneVisibleSupportLink,
  cloneVisibleWaitlistForm,
  cloneVisibleWebsiteQuoteOffer,
  cloneVisibleWebsitesSeoLink,
  ensureMessageActionsRow,
  hideRegisterButtonsIn,
  removeWebsiteQuoteUiIn,
  INSTALL_HANDOFF_CLASS,
  type ZiaInlineActionTemplates,
  WEBSITES_SEO_HANDOFF_CLASS,
} from './inline-message-actions';

export type ZiaHandoffDom = ZiaInlineActionTemplates & {
  waitlistForm: HTMLFormElement;
  quoteForm: HTMLFormElement;
  actionTemplates: HTMLElement;
  showInstallAction: boolean;
  showContactAction: boolean;
  showWebsitesSeoAction: boolean;
  supportUrl: string;
};

export type ZiaHandoffTranscript = {
  getHandoffAnchorMessage: () => HTMLElement | null;
  getOrphanActionsRow: () => HTMLElement;
  scrollTranscriptToBottom: () => void;
};

export type ZiaHandoffController = {
  applyHandoff: (handoff: ZiaHandoff | null) => void;
  isPluginWaitlistOfferOpen: () => boolean;
  closePluginWaitlistOffer: () => void;
  isInlineWaitlistFormOpen: () => boolean;
  openInlineWaitlistForm: (registerButton: HTMLButtonElement | null) => void;
  openInlineQuoteForm: (quoteBlock: HTMLElement | null) => void;
  cancelInlineQuoteForm: (form: HTMLFormElement | null) => void;
  closeInlineHandoffForms: (options?: { restoreTriggers?: boolean }) => void;
  getDismissWaitlistOfferOnPanelClose: () => boolean;
  setDismissWaitlistOfferOnPanelClose: (value: boolean) => void;
  closeWebsiteQuoteOfferSession: () => void;
  dismissInstallHandoff: (link: HTMLAnchorElement) => void;
  dismissWebsitesSeoHandoff: (link: HTMLAnchorElement) => void;
  declineWebsiteQuote: (options: {
    showInstallAction: boolean;
    appendMessage: (role: 'user' | 'assistant', content: string) => void;
    pushHistory: (turn: { role: 'user' | 'assistant'; content: string }) => void;
    labels: ZiaWidgetConfig['labels'];
    quoteBlock: HTMLElement | null;
  }) => void;
};

export function createZiaHandoffController(
  config: ZiaWidgetConfig,
  dom: ZiaHandoffDom,
  transcript: ZiaHandoffTranscript,
): ZiaHandoffController {
  const {
    registerInterest,
    websiteQuoteOffer,
    installLink,
    contactLink,
    websitesSeoLink,
    supportLink,
    waitlistForm,
    quoteForm,
    actionTemplates,
    showInstallAction,
    showContactAction,
    showWebsitesSeoAction,
    supportUrl,
  } = dom;

  const templates: ZiaInlineActionTemplates = {
    registerInterest,
    websiteQuoteOffer,
    installLink,
    contactLink,
    websitesSeoLink,
    supportLink,
  };

  let waitlistOfferClosedSession = config.mode === 'plugin' ? config.waitlistOfferClosed : false;
  const afterSetupIntroSeenOnClient =
    config.mode === 'plugin' &&
    (config.afterSetupIntroPlayed || isAfterSetupIntroStoredLocally());
  const restoreWaitlistOfferOnMount =
    config.mode === 'plugin' &&
    config.licensed &&
    config.shellMode === 'after_setup' &&
    !waitlistOfferClosedSession &&
    afterSetupIntroSeenOnClient;
  let waitlistOfferOpenSession = restoreWaitlistOfferOnMount;
  let websiteQuoteOfferOpenSession = false;
  let websiteQuoteDeclinedSession = false;
  let websiteWaitlistOfferOpenSession = false;
  let contactHandoffOpenSession = false;
  let supportHandoffOpenSession = false;
  let installHandoffOpenSession = false;
  let installLinkRevealedSession = false;
  let websitesSeoHandoffOpenSession = false;
  let websitesSeoLinkRevealedSession = false;
  let dismissWaitlistOfferOnPanelClose = false;
  let inlineWaitlistForm: HTMLFormElement | null = null;
  let inlineQuoteForm: HTMLFormElement | null = null;
  let suppressedRegisterButton: HTMLButtonElement | null = null;
  let lastWebsiteQuoteBlock: HTMLElement | null = null;

  const resolveActionsRow = (): HTMLElement => {
    const anchorMessage = transcript.getHandoffAnchorMessage();
    if (anchorMessage) {
      return ensureMessageActionsRow(anchorMessage);
    }
    return transcript.getOrphanActionsRow();
  };

  const appendInlineHandoffUi = (handoff: ZiaHandoff | null, persistentOnly = false): void => {
    const appendRegister =
      !persistentOnly &&
      handoff === 'waitlist' &&
      ((config.mode === 'plugin' && isPluginWaitlistOfferOpen() && waitlistOfferOpenSession) ||
        (config.mode === 'website' && websiteWaitlistOfferOpenSession));
    const appendWebsiteQuote =
      !persistentOnly &&
      handoff === 'website_quote' &&
      config.mode === 'website' &&
      !isWebsiteQuoteOfferClosed(config.visitorId);
    const handoffButtonsVisible = appendRegister || appendWebsiteQuote;

    const showPersistentLinks =
      handoffButtonsVisible ||
      installHandoffOpenSession ||
      installLinkRevealedSession ||
      websitesSeoHandoffOpenSession ||
      websitesSeoLinkRevealedSession ||
      websiteQuoteDeclinedSession ||
      contactHandoffOpenSession ||
      websiteWaitlistOfferOpenSession ||
      supportHandoffOpenSession;

    const tuneUpContactFooter =
      persistentOnly && websiteQuoteDeclinedSession && handoff === null && config.mode === 'website';

    const appendInstall =
      showInstallAction &&
      !contactHandoffOpenSession &&
      showPersistentLinks &&
      (persistentOnly || handoff !== null) &&
      (config.mode === 'plugin' ||
        installHandoffOpenSession ||
        installLinkRevealedSession ||
        tuneUpContactFooter);
    const appendContact =
      showContactAction &&
      (tuneUpContactFooter ||
        contactHandoffOpenSession ||
        (handoff === 'contact' && !persistentOnly));
    const appendWebsites =
      showWebsitesSeoAction &&
      (showPersistentLinks || websitesSeoHandoffOpenSession) &&
      !persistentOnly &&
      handoff !== null;
    const appendSupport =
      supportUrl.trim() !== '' &&
      supportHandoffOpenSession &&
      (persistentOnly || handoff === 'support');

    if (
      !appendRegister &&
      !appendWebsiteQuote &&
      !appendInstall &&
      !appendContact &&
      !appendWebsites &&
      !appendSupport
    ) {
      return;
    }

    const actionsRow = resolveActionsRow();
    const group = appendActionGroup(actionsRow);

    if (appendRegister) {
      group.append(cloneVisibleRegisterButton(templates.registerInterest));
    }

    if (appendWebsiteQuote) {
      const block = cloneVisibleWebsiteQuoteOffer(templates.websiteQuoteOffer);
      group.append(block);
      lastWebsiteQuoteBlock = block;
    }

    if (appendInstall) {
      const emphasize = showInstallAction && installHandoffOpenSession && handoff === 'install';
      group.append(
        cloneVisibleInstallLink(templates.installLink, {
          handoffEmphasis: emphasize,
        }),
      );
    }

    if (appendContact) {
      group.append(cloneVisibleContactLink(templates.contactLink));
    }

    if (appendWebsites) {
      const emphasize = showWebsitesSeoAction && websitesSeoHandoffOpenSession && handoff === 'websites_seo';
      group.append(
        cloneVisibleWebsitesSeoLink(templates.websitesSeoLink, {
          handoffEmphasis: emphasize,
        }),
      );
    }

    if (appendSupport) {
      group.append(cloneVisibleSupportLink(templates.supportLink));
    }

    const panelBody = actionTemplates.closest('.zippio-zia-panel')?.querySelector('.zippio-zia-panel__body');
    if (appendInstall && handoff === 'install' && panelBody) {
      const installAnchor = group.querySelector<HTMLAnchorElement>('.zippio-zia-actions__install');
      installAnchor?.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }

    if (appendWebsites && handoff === 'websites_seo' && panelBody) {
      const websitesAnchor = group.querySelector<HTMLAnchorElement>('.zippio-zia-actions__websites');
      websitesAnchor?.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }

    transcript.scrollTranscriptToBottom();
  };

  const isWebsiteQuoteOfferOpen = (): boolean =>
    config.mode === 'website' &&
    websiteQuoteOfferOpenSession &&
    !isWebsiteQuoteOfferClosed(config.visitorId);

  const isPluginWaitlistOfferOpen = (): boolean =>
    config.mode === 'plugin' &&
    config.licensed &&
    config.shellMode === 'after_setup' &&
    !waitlistOfferClosedSession;

  const applyHandoff = (handoff: ZiaHandoff | null): void => {
    if (handoff === 'waitlist' && isPluginWaitlistOfferOpen()) {
      waitlistOfferOpenSession = true;
    }

    if (handoff === 'website_quote' && config.mode === 'website' && !isWebsiteQuoteOfferClosed(config.visitorId)) {
      websiteQuoteOfferOpenSession = true;
    }

    if (handoff === 'waitlist' && config.mode === 'website') {
      websiteWaitlistOfferOpenSession = true;
    }

    if (handoff === 'contact' && config.mode === 'website') {
      contactHandoffOpenSession = true;
    }

    if (handoff === 'support') {
      supportHandoffOpenSession = true;
    }

    if (handoff === 'install' && showInstallAction) {
      installHandoffOpenSession = true;
      installLinkRevealedSession = true;
    }

    if (handoff === 'websites_seo' && showWebsitesSeoAction && config.mode === 'website') {
      websitesSeoHandoffOpenSession = true;
      websitesSeoLinkRevealedSession = true;
    }

    if (handoff === null && restoreWaitlistOfferOnMount && isPluginWaitlistOfferOpen() && waitlistOfferOpenSession) {
      appendInlineHandoffUi('waitlist');
      return;
    }

    if (handoff === null && supportHandoffOpenSession) {
      appendInlineHandoffUi(null, true);
      return;
    }

    if (handoff !== null) {
      appendInlineHandoffUi(handoff);
    }
  };

  const dismissInstallHandoff = (link: HTMLAnchorElement): void => {
    link.classList.remove(INSTALL_HANDOFF_CLASS);
    if (!installHandoffOpenSession) {
      return;
    }

    installHandoffOpenSession = false;
  };

  const dismissWebsitesSeoHandoff = (link: HTMLAnchorElement): void => {
    link.classList.remove(WEBSITES_SEO_HANDOFF_CLASS);
    if (!websitesSeoHandoffOpenSession) {
      return;
    }

    websitesSeoHandoffOpenSession = false;
  };

  const closePluginWaitlistOffer = (): void => {
    if (config.mode !== 'plugin' || waitlistOfferClosedSession) {
      return;
    }

    closeInlineHandoffForms();
    waitlistOfferClosedSession = true;
    waitlistOfferOpenSession = false;
    dismissWaitlistOfferOnPanelClose = false;
    const panel = actionTemplates.closest('.zippio-zia-panel');
    if (panel) {
      hideRegisterButtonsIn(panel);
    }
    void markWaitlistOfferClosed(config as ZiaPluginConfig);
  };

  const restoreSuppressedRegisterButton = (): void => {
    if (!suppressedRegisterButton) {
      return;
    }
    suppressedRegisterButton.hidden = false;
    suppressedRegisterButton.classList.remove('zippio-zia-actions__register--hidden');
    suppressedRegisterButton = null;
  };

  const closeInlineHandoffForms = (options?: { restoreTriggers?: boolean }): void => {
    inlineWaitlistForm?.remove();
    inlineWaitlistForm = null;
    inlineQuoteForm?.remove();
    inlineQuoteForm = null;
    if (options?.restoreTriggers) {
      restoreSuppressedRegisterButton();
    } else {
      suppressedRegisterButton = null;
    }
  };

  const resolveActionsRowNear = (node: HTMLElement | null): HTMLElement => {
    const fromMessage = node?.closest<HTMLElement>('.zippio-zia-message__actions');
    if (fromMessage) {
      return fromMessage;
    }
    return resolveActionsRow();
  };

  const openInlineWaitlistForm = (registerButton: HTMLButtonElement | null): void => {
    closeInlineHandoffForms();
    suppressedRegisterButton = registerButton;
    if (registerButton) {
      registerButton.hidden = true;
      registerButton.classList.add('zippio-zia-actions__register--hidden');
    }
    const actionsRow = resolveActionsRowNear(registerButton);
    const group = appendActionGroup(actionsRow);
    const form = cloneVisibleWaitlistForm(waitlistForm);
    group.append(form);
    inlineWaitlistForm = form;
    transcript.scrollTranscriptToBottom();
    form.querySelector<HTMLInputElement>('.zippio-zia-waitlist__name')?.focus();
  };

  const openInlineQuoteForm = (quoteBlock: HTMLElement | null): void => {
    closeInlineHandoffForms();
    const form = cloneVisibleQuoteForm(quoteForm);

    if (quoteBlock?.isConnected) {
      quoteBlock.replaceWith(form);
    } else {
      const actionsRow = resolveActionsRowNear(quoteBlock);
      const group = appendActionGroup(actionsRow);
      group.append(form);
    }

    inlineQuoteForm = form;
    transcript.scrollTranscriptToBottom();
    form.querySelector<HTMLInputElement>('.zippio-zia-quote__name')?.focus();
  };

  const cancelInlineQuoteForm = (form: HTMLFormElement | null): void => {
    if (!form?.isConnected || form !== inlineQuoteForm) {
      form?.remove();
      inlineQuoteForm = null;
      return;
    }

    const offer = cloneVisibleWebsiteQuoteOffer(templates.websiteQuoteOffer);
    form.replaceWith(offer);
    inlineQuoteForm = null;
    lastWebsiteQuoteBlock = offer;
    transcript.scrollTranscriptToBottom();
  };

  const isInlineWaitlistFormOpen = (): boolean => inlineWaitlistForm?.isConnected === true;

  applyHandoff(null);

  return {
    applyHandoff,
    isPluginWaitlistOfferOpen,
    closePluginWaitlistOffer,
    isInlineWaitlistFormOpen,
    openInlineWaitlistForm,
    openInlineQuoteForm,
    cancelInlineQuoteForm,
    closeInlineHandoffForms,
    getDismissWaitlistOfferOnPanelClose: () => dismissWaitlistOfferOnPanelClose,
    setDismissWaitlistOfferOnPanelClose: (value) => {
      dismissWaitlistOfferOnPanelClose = value;
    },
    closeWebsiteQuoteOfferSession: () => {
      closeInlineHandoffForms();
      websiteQuoteOfferOpenSession = false;
      const panel = actionTemplates.closest('.zippio-zia-panel');
      if (panel) {
        removeWebsiteQuoteUiIn(panel);
      }
      if (config.mode === 'website') {
        markWebsiteQuoteOfferClosed(config.visitorId);
      }
    },
    dismissInstallHandoff,
    dismissWebsitesSeoHandoff,
    declineWebsiteQuote: ({ showInstallAction: showInstall, appendMessage, pushHistory, labels, quoteBlock }) => {
      if (config.mode !== 'website') {
        return;
      }
      closeInlineHandoffForms();
      const tuneUpMessage = showInstall
        ? labels.websiteQuoteNoTuneUp
        : labels.websiteQuoteNoTuneUpWithoutInstall;
      websiteQuoteOfferOpenSession = false;
      websiteQuoteDeclinedSession = true;
      const block = quoteBlock ?? lastWebsiteQuoteBlock;
      if (block?.isConnected) {
        block.remove();
      }
      appendMessage('user', labels.websiteQuoteNo);
      pushHistory({ role: 'user', content: 'No' });
      appendMessage('assistant', tuneUpMessage);
      pushHistory({ role: 'assistant', content: tuneUpMessage });
      appendInlineHandoffUi(null, true);
      markWebsiteQuoteOfferClosed(config.visitorId);
    },
  };
}