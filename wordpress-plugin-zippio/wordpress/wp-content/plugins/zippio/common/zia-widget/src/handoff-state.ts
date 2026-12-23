import { markWaitlistOfferClosed } from './plugin-boot';
import { isWebsiteQuoteOfferClosed, markWebsiteQuoteOfferClosed } from './website-boot';
import type { ZiaHandoff, ZiaPluginConfig, ZiaWidgetConfig } from './types';
import { isAfterSetupIntroStoredLocally } from './after-setup-intro-storage';
import {
  appendActionGroup,
  cloneVisibleInstallLink,
  cloneVisibleRegisterButton,
  cloneVisibleSupportLink,
  cloneVisibleWebsiteQuoteOffer,
  cloneVisibleWebsitesSeoLink,
  ensureMessageActionsRow,
  hideRegisterButtonsIn,
  hideWebsiteQuoteBlock,
  hideWebsiteQuoteBlocksIn,
  INSTALL_HANDOFF_CLASS,
  type ZiaInlineActionTemplates,
  WEBSITES_SEO_HANDOFF_CLASS,
} from './inline-message-actions';

export type ZiaHandoffDom = ZiaInlineActionTemplates & {
  waitlistForm: HTMLFormElement;
  quoteForm: HTMLFormElement;
  composer: HTMLElement;
  actionTemplates: HTMLElement;
  showInstallAction: boolean;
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
  setHandoffPanelsOpen: (waitlistOpen: boolean, quoteOpen: boolean) => void;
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
    websitesSeoLink,
    supportLink,
    waitlistForm,
    quoteForm,
    composer,
    actionTemplates,
    showInstallAction,
    showWebsitesSeoAction,
    supportUrl,
  } = dom;

  const templates: ZiaInlineActionTemplates = {
    registerInterest,
    websiteQuoteOffer,
    installLink,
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
  let installHandoffOpenSession = false;
  let installLinkRevealedSession = false;
  let websitesSeoHandoffOpenSession = false;
  let websitesSeoLinkRevealedSession = false;
  let dismissWaitlistOfferOnPanelClose = false;
  let handoffPanelOpen = false;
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
      !persistentOnly && handoff === 'waitlist' && isPluginWaitlistOfferOpen() && waitlistOfferOpenSession;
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
      websiteQuoteDeclinedSession;

    const appendInstall =
      showInstallAction && showPersistentLinks && (persistentOnly || handoff !== null);
    const appendWebsites =
      showWebsitesSeoAction &&
      (showPersistentLinks || websitesSeoHandoffOpenSession) &&
      !persistentOnly &&
      handoff !== null;
    const appendSupport =
      showPersistentLinks && supportUrl.trim() !== '' && (persistentOnly || handoff !== null);

    if (!appendRegister && !appendWebsiteQuote && !appendInstall && !appendWebsites && !appendSupport) {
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

    waitlistOfferClosedSession = true;
    waitlistOfferOpenSession = false;
    dismissWaitlistOfferOnPanelClose = false;
    const panel = actionTemplates.closest('.zippio-zia-panel');
    if (panel) {
      hideRegisterButtonsIn(panel);
    }
    void markWaitlistOfferClosed(config as ZiaPluginConfig);
  };

  const setHandoffPanelsOpen = (waitlistOpen: boolean, quoteOpen: boolean): void => {
    waitlistForm.classList.toggle('zippio-zia-waitlist--hidden', !waitlistOpen);
    waitlistForm.hidden = !waitlistOpen;
    quoteForm.classList.toggle('zippio-zia-quote--hidden', !quoteOpen);
    quoteForm.hidden = !quoteOpen;
    handoffPanelOpen = waitlistOpen || quoteOpen;
    composer.hidden = handoffPanelOpen;
    composer.classList.toggle('zippio-zia-composer--hidden', handoffPanelOpen);
  };

  applyHandoff(null);

  return {
    applyHandoff,
    isPluginWaitlistOfferOpen,
    closePluginWaitlistOffer,
    setHandoffPanelsOpen,
    getDismissWaitlistOfferOnPanelClose: () => dismissWaitlistOfferOnPanelClose,
    setDismissWaitlistOfferOnPanelClose: (value) => {
      dismissWaitlistOfferOnPanelClose = value;
    },
    closeWebsiteQuoteOfferSession: () => {
      websiteQuoteOfferOpenSession = false;
      const panel = actionTemplates.closest('.zippio-zia-panel');
      if (panel) {
        hideWebsiteQuoteBlocksIn(panel);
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
      const tuneUpMessage = showInstall
        ? labels.websiteQuoteNoTuneUp
        : labels.websiteQuoteNoTuneUpWithoutInstall;
      websiteQuoteOfferOpenSession = false;
      websiteQuoteDeclinedSession = true;
      const block = quoteBlock ?? lastWebsiteQuoteBlock;
      if (block) {
        hideWebsiteQuoteBlock(block);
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