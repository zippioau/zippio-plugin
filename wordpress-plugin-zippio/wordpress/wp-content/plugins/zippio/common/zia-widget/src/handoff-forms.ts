import { submitWebsiteQuote } from './quote-handoff';
import { submitPluginWaitlist } from './waitlist-handoff';
import { pushChatHistoryTurn } from './widget-utils';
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
  transcript: HTMLElement;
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
    transcript,
    appendMessage,
    history,
    showInstallAction,
    getSending,
    setSending,
  } = options;

  const {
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

  transcript.addEventListener('click', (event) => {
    const target = event.target;
    if (!(target instanceof Element)) {
      return;
    }

    const register = target.closest<HTMLButtonElement>('.zippio-zia-actions__register:not([hidden])');
    if (register && handoff.isPluginWaitlistOfferOpen() && !getSending()) {
      handoff.setDismissWaitlistOfferOnPanelClose(false);
      panelOpen.setOpen(true);
      handoff.setHandoffPanelsOpen(true, false);
      return;
    }

    const quoteYes = target.closest<HTMLButtonElement>('.zippio-zia-actions__quote:not([hidden])');
    if (quoteYes && config.mode === 'website' && !getSending()) {
      panelOpen.setOpen(true);
      handoff.setHandoffPanelsOpen(false, true);
      return;
    }

    const quoteNo = target.closest<HTMLButtonElement>('.zippio-zia-actions__quote-no:not([hidden])');
    if (quoteNo && config.mode === 'website' && !getSending()) {
      const quoteBlock = quoteNo.closest<HTMLElement>('.zippio-zia-actions__website-quote');
      handoff.declineWebsiteQuote({
        showInstallAction,
        appendMessage,
        pushHistory: (turn) => {
          pushChatHistoryTurn(history, turn);
        },
        labels: config.labels,
        quoteBlock,
      });
    }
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