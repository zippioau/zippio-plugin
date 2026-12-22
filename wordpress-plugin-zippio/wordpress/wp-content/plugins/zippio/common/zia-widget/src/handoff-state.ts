import { markWaitlistOfferClosed } from './plugin-boot';
import { isWebsiteQuoteOfferClosed, markWebsiteQuoteOfferClosed } from './website-boot';
import type { ZiaHandoff, ZiaPluginConfig, ZiaWidgetConfig } from './types';
import { isAfterSetupIntroStoredLocally } from './after-setup-intro-storage';

export type ZiaHandoffDom = {
  registerInterest: HTMLButtonElement;
  quoteYes: HTMLButtonElement;
  quoteNo: HTMLButtonElement;
  waitlistForm: HTMLFormElement;
  quoteForm: HTMLFormElement;
  composer: HTMLElement;
  actionsFooter: HTMLElement;
};

export type ZiaHandoffController = {
  applyHandoff: (handoff: ZiaHandoff | null) => void;
  isPluginWaitlistOfferOpen: () => boolean;
  closePluginWaitlistOffer: () => void;
  setHandoffPanelsOpen: (waitlistOpen: boolean, quoteOpen: boolean) => void;
  getDismissWaitlistOfferOnPanelClose: () => boolean;
  setDismissWaitlistOfferOnPanelClose: (value: boolean) => void;
  closeWebsiteQuoteOfferSession: () => void;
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

export function createZiaHandoffController(
  config: ZiaWidgetConfig,
  dom: ZiaHandoffDom,
): ZiaHandoffController {
  const { registerInterest, quoteYes, quoteNo, waitlistForm, quoteForm, composer, actionsFooter } = dom;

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
    const panelOpen = waitlistOpen || quoteOpen;
    composer.hidden = panelOpen;
    composer.classList.toggle('zippio-zia-composer--hidden', panelOpen);
    actionsFooter.hidden = panelOpen;
    actionsFooter.classList.toggle('zippio-zia-actions--hidden', panelOpen);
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
    declineWebsiteQuote: ({ showInstallAction, appendMessage, pushHistory, labels }) => {
      if (config.mode !== 'website') {
        return;
      }
      const tuneUpMessage = showInstallAction
        ? labels.websiteQuoteNoTuneUp
        : labels.websiteQuoteNoTuneUpWithoutInstall;
      websiteQuoteOfferOpenSession = false;
      applyHandoff(null);
      appendMessage('user', labels.websiteQuoteNo);
      pushHistory({ role: 'user', content: 'No' });
      appendMessage('assistant', tuneUpMessage);
      pushHistory({ role: 'assistant', content: tuneUpMessage });
      markWebsiteQuoteOfferClosed(config.visitorId);
    },
  };
}