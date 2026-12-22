import { submitWebsiteQuote } from './quote-handoff';
import { submitPluginWaitlist } from './waitlist-handoff';
import { trimChatHistoryInPlace } from './widget-utils';
import type { ZiaHandoffController } from './handoff-state';
import type { AppendZiaMessage } from './widget-transcript';
import type { ZiaChatTurn, ZiaPluginConfig, ZiaWebsiteConfig, ZiaWidgetConfig } from './types';
import type { PanelOpenController } from './plugin-shell';
import type { ZiaWidgetElements } from './widget-dom';

export function wireZiaHandoffForms(options: {
  config: ZiaWidgetConfig;
  elements: ZiaWidgetElements;
  handoff: ZiaHandoffController;
  panelOpen: PanelOpenController;
  appendMessage: AppendZiaMessage;
  history: ZiaChatTurn[];
  showInstallAction: boolean;
  getSending: () => boolean;
  setSending: (value: boolean) => void;
}): void {
  const {
    config,
    elements,
    handoff,
    panelOpen,
    appendMessage,
    history,
    showInstallAction,
    getSending,
    setSending,
  } = options;

  const {
    registerInterest,
    quoteYes,
    quoteNo,
    waitlistForm,
    waitlistName,
    waitlistBusiness,
    waitlistEmail,
    waitlistPhone,
    waitlistWebsite,
    waitlistCancel,
    waitlistSubmit,
    quoteForm,
    quoteName,
    quoteBusiness,
    quoteEmail,
    quotePhone,
    quoteWebsite,
    quoteCancel,
    quoteSubmit,
  } = elements;

  registerInterest.addEventListener('click', () => {
    if (!handoff.isPluginWaitlistOfferOpen() || getSending()) {
      return;
    }
    handoff.setDismissWaitlistOfferOnPanelClose(false);
    panelOpen.setOpen(true);
    handoff.setHandoffPanelsOpen(true, false);
  });

  quoteYes.addEventListener('click', () => {
    if (config.mode !== 'website' || getSending()) {
      return;
    }
    panelOpen.setOpen(true);
    handoff.setHandoffPanelsOpen(false, true);
  });

  quoteNo.addEventListener('click', () => {
    if (config.mode !== 'website' || getSending()) {
      return;
    }
    handoff.declineWebsiteQuote({
      showInstallAction,
      appendMessage,
      pushHistory: (turn) => {
        history.push(turn);
        trimChatHistoryInPlace(history);
      },
      labels: config.labels,
    });
  });

  waitlistCancel.addEventListener('click', () => {
    handoff.setHandoffPanelsOpen(false, false);
    handoff.closePluginWaitlistOffer();
  });

  quoteCancel.addEventListener('click', () => {
    handoff.setHandoffPanelsOpen(false, false);
  });

  waitlistForm.addEventListener('submit', (event) => {
    event.preventDefault();
    if (!handoff.isPluginWaitlistOfferOpen() || getSending()) {
      return;
    }

    void (async () => {
      setSending(true);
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

        const message = await submitPluginWaitlist(config as ZiaPluginConfig, values);

        waitlistForm.reset();
        handoff.setHandoffPanelsOpen(false, false);
        handoff.closePluginWaitlistOffer();
        appendMessage('assistant', message);
      } catch (error) {
        const message = error instanceof Error ? error.message : config.labels.errorGeneric;
        appendMessage('assistant', message);
      } finally {
        setSending(false);
        waitlistSubmit.disabled = false;
      }
    })();
  });

  quoteForm.addEventListener('submit', (event) => {
    event.preventDefault();
    if (config.mode !== 'website' || getSending()) {
      return;
    }

    void (async () => {
      setSending(true);
      quoteSubmit.disabled = true;

      try {
        const values = {
          name: quoteName.value.trim(),
          business: quoteBusiness.value.trim(),
          email: quoteEmail.value.trim(),
          phone: quotePhone.value.trim(),
          website: quoteWebsite.value.trim(),
        };

        const message = await submitWebsiteQuote(config as ZiaWebsiteConfig, values);
        quoteForm.reset();
        handoff.setHandoffPanelsOpen(false, false);
        handoff.closeWebsiteQuoteOfferSession();
        appendMessage('assistant', message);
      } catch (error) {
        const message = error instanceof Error ? error.message : config.labels.errorGeneric;
        appendMessage('assistant', message);
      } finally {
        setSending(false);
        quoteSubmit.disabled = false;
      }
    })();
  });
}