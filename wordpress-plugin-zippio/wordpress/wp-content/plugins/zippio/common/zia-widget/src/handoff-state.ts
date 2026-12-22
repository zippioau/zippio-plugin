import { markWaitlistOfferClosed } from './plugin-boot';
import { syncPanelMinHeightForActionsFooter } from './panel-layout';
import { isWebsiteQuoteOfferClosed, markWebsiteQuoteOfferClosed } from './website-boot';
import type { ZiaHandoff, ZiaPluginConfig, ZiaWidgetConfig } from './types';
import { isAfterSetupIntroStoredLocally } from './after-setup-intro-storage';

function setSectionVisible(section: HTMLElement, visible: boolean, hiddenClass: string): void {
  section.hidden = !visible;
  section.classList.toggle(hiddenClass, !visible);
}

export type ZiaHandoffDom = {
  registerInterest: HTMLButtonElement;
  websiteQuoteOffer: HTMLElement;
  quoteYes: HTMLButtonElement;
  quoteNo: HTMLButtonElement;
  installLink: HTMLAnchorElement;
  websitesSeoLink: HTMLAnchorElement;
  supportLink: HTMLAnchorElement;
  waitlistForm: HTMLFormElement;
  quoteForm: HTMLFormElement;
  composer: HTMLElement;
  panel: HTMLElement;
  actionsFooter: HTMLElement;
  showInstallAction: boolean;
  showWebsitesSeoAction: boolean;
  supportUrl: string;
};

export type ZiaHandoffController = {
  applyHandoff: (handoff: ZiaHandoff | null) => void;
  isPluginWaitlistOfferOpen: () => boolean;
  closePluginWaitlistOffer: () => void;
  setHandoffPanelsOpen: (waitlistOpen: boolean, quoteOpen: boolean) => void;
  getDismissWaitlistOfferOnPanelClose: () => boolean;
  setDismissWaitlistOfferOnPanelClose: (value: boolean) => void;
  closeWebsiteQuoteOfferSession: () => void;
  dismissInstallHandoff: () => void;
  dismissWebsitesSeoHandoff: () => void;
  declineWebsiteQuote: (options: {
    showInstallAction: boolean;
    appendMessage: (role: 'user' | 'assistant', content: string) => void;
    pushHistory: (turn: { role: 'user' | 'assistant'; content: string }) => void;
    labels: ZiaWidgetConfig['labels'];
  }) => void;
};

function setActionButtonVisible(button: HTMLButtonElement, visible: boolean, hiddenClass: string): void {
  button.hidden = !visible;
  button.classList.toggle(hiddenClass, !visible);
}

function setActionLinkVisible(link: HTMLAnchorElement, visible: boolean, hiddenClass: string): void {
  link.hidden = !visible;
  link.classList.toggle(hiddenClass, !visible);
}

const INSTALL_HANDOFF_CLASS = 'zippio-zia-actions__install--handoff';
const WEBSITES_SEO_HANDOFF_CLASS = 'zippio-zia-actions__websites--handoff';

function setInstallHandoffEmphasis(installLink: HTMLAnchorElement, active: boolean): void {
  installLink.classList.toggle(INSTALL_HANDOFF_CLASS, active);
}

function setWebsitesSeoHandoffEmphasis(websitesSeoLink: HTMLAnchorElement, active: boolean): void {
  websitesSeoLink.classList.toggle(WEBSITES_SEO_HANDOFF_CLASS, active);
}

export function createZiaHandoffController(
  config: ZiaWidgetConfig,
  dom: ZiaHandoffDom,
): ZiaHandoffController {
  const {
    registerInterest,
    websiteQuoteOffer,
    quoteYes,
    quoteNo,
    installLink,
    websitesSeoLink,
    supportLink,
    waitlistForm,
    quoteForm,
    composer,
    panel,
    actionsFooter,
    showInstallAction,
    showWebsitesSeoAction,
    supportUrl,
  } = dom;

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

  const setWebsiteQuoteOfferVisible = (visible: boolean): void => {
    setSectionVisible(websiteQuoteOffer, visible, 'zippio-zia-actions__website-quote--hidden');
    setActionButtonVisible(quoteYes, visible, 'zippio-zia-actions__quote--hidden');
    setActionButtonVisible(quoteNo, visible, 'zippio-zia-actions__quote-no--hidden');
  };

  const syncActionsFooterChrome = (): void => {
    const wasFooterVisible = !actionsFooter.hidden;
    const panelHeightBeforeShow = panel.offsetHeight;
    const footerHeightBeforeHide = wasFooterVisible ? actionsFooter.offsetHeight : 0;

    const hasVisibleChild =
      !registerInterest.hidden ||
      !websiteQuoteOffer.hidden ||
      !installLink.hidden ||
      !websitesSeoLink.hidden ||
      !supportLink.hidden;
    const show = hasVisibleChild;
    actionsFooter.hidden = !show;
    actionsFooter.classList.toggle('zippio-zia-actions--hidden', !show);

    syncPanelMinHeightForActionsFooter(panel, actionsFooter, {
      wasVisible: wasFooterVisible,
      isVisible: show,
      panelHeightBeforeShow: !wasFooterVisible && show ? panelHeightBeforeShow : undefined,
      footerHeightBeforeHide: wasFooterVisible && !show ? footerHeightBeforeHide : undefined,
    });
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
    setActionButtonVisible(registerInterest, false, 'zippio-zia-actions__register--hidden');
    setWebsiteQuoteOfferVisible(false);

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
      setWebsiteQuoteOfferVisible(true);
    }

    if (handoff === 'install' && showInstallAction) {
      installHandoffOpenSession = true;
      installLinkRevealedSession = true;
    }

    if (
      handoff === 'websites_seo' &&
      showWebsitesSeoAction &&
      config.mode === 'website'
    ) {
      websitesSeoHandoffOpenSession = true;
      websitesSeoLinkRevealedSession = true;
    }

    setInstallHandoffEmphasis(installLink, showInstallAction && installHandoffOpenSession);
    setWebsitesSeoHandoffEmphasis(
      websitesSeoLink,
      showWebsitesSeoAction && websitesSeoHandoffOpenSession,
    );

    const handoffButtonsVisible = !registerInterest.hidden || !websiteQuoteOffer.hidden;
    const showPersistentLinks =
      handoffButtonsVisible ||
      installHandoffOpenSession ||
      installLinkRevealedSession ||
      websitesSeoHandoffOpenSession ||
      websitesSeoLinkRevealedSession ||
      websiteQuoteDeclinedSession;

    setActionLinkVisible(
      installLink,
      showInstallAction && showPersistentLinks,
      'zippio-zia-actions__install--hidden',
    );
    setActionLinkVisible(
      websitesSeoLink,
      showWebsitesSeoAction && (showPersistentLinks || websitesSeoHandoffOpenSession),
      'zippio-zia-actions__websites--hidden',
    );
    setActionLinkVisible(
      supportLink,
      showPersistentLinks && supportUrl.trim() !== '',
      'zippio-zia-actions__support--hidden',
    );

    if (handoff === 'install' && showInstallAction && typeof installLink.scrollIntoView === 'function') {
      installLink.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }

    if (
      handoff === 'websites_seo' &&
      showWebsitesSeoAction &&
      typeof websitesSeoLink.scrollIntoView === 'function'
    ) {
      websitesSeoLink.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }

    syncActionsFooterChrome();
  };

  const dismissInstallHandoff = (): void => {
    if (!installHandoffOpenSession) {
      return;
    }

    installHandoffOpenSession = false;
    setInstallHandoffEmphasis(installLink, false);
    applyHandoff(null);
  };

  const dismissWebsitesSeoHandoff = (): void => {
    if (!websitesSeoHandoffOpenSession) {
      return;
    }

    websitesSeoHandoffOpenSession = false;
    setWebsitesSeoHandoffEmphasis(websitesSeoLink, false);
    applyHandoff(null);
  };

  const closePluginWaitlistOffer = (): void => {
    if (config.mode !== 'plugin' || waitlistOfferClosedSession) {
      return;
    }

    waitlistOfferClosedSession = true;
    waitlistOfferOpenSession = false;
    dismissWaitlistOfferOnPanelClose = false;
    applyHandoff(null);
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
    syncActionsFooterChrome();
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
      if (config.mode === 'website') {
        markWebsiteQuoteOfferClosed(config.visitorId);
      }
      applyHandoff(null);
    },
    dismissInstallHandoff,
    dismissWebsitesSeoHandoff,
    declineWebsiteQuote: ({ showInstallAction, appendMessage, pushHistory, labels }) => {
      if (config.mode !== 'website') {
        return;
      }
      const tuneUpMessage = showInstallAction
        ? labels.websiteQuoteNoTuneUp
        : labels.websiteQuoteNoTuneUpWithoutInstall;
      websiteQuoteOfferOpenSession = false;
      websiteQuoteDeclinedSession = true;
      applyHandoff(null);
      appendMessage('user', labels.websiteQuoteNo);
      pushHistory({ role: 'user', content: 'No' });
      appendMessage('assistant', tuneUpMessage);
      pushHistory({ role: 'assistant', content: tuneUpMessage });
      markWebsiteQuoteOfferClosed(config.visitorId);
    },
  };
}