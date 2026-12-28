import { isHandoffFormTemplate } from './inline-message-actions';
import { submitWebsiteQuote } from './quote-handoff';
import { submitPluginWaitlist, submitWebsiteWaitlist } from './waitlist-handoff';
import { normalizeUserWebsiteInput, pushChatHistoryTurn } from './widget-utils';
import type { ZiaHandoffController } from './handoff-state';
import type { AppendZiaMessage } from './widget-transcript';
import type { ZiaChatTurn, ZiaPluginConfig, ZiaWebsiteConfig, ZiaWidgetConfig } from './types';
import type { PanelOpenController } from './plugin-shell';

export function wireZiaHandoffForms(options: {
  config: ZiaWidgetConfig;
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
    handoff,
    panelOpen,
    transcript,
    appendMessage,
    history,
    showInstallAction,
    getSending,
    setSending,
  } = options;

  transcript.addEventListener('click', (event) => {
    const target = event.target;
    if (!(target instanceof Element)) {
      return;
    }

    if (isHandoffFormTemplate(target)) {
      return;
    }

    const waitlistCancel = target.closest<HTMLButtonElement>('.zippio-zia-waitlist__cancel');
    if (waitlistCancel) {
      handoff.closeInlineHandoffForms();
      handoff.closePluginWaitlistOffer();
      return;
    }

    const quoteCancel = target.closest<HTMLButtonElement>('.zippio-zia-quote__cancel');
    if (quoteCancel) {
      handoff.cancelInlineQuoteForm(quoteCancel.closest<HTMLFormElement>('.zippio-zia-quote'));
      return;
    }

    const register = target.closest<HTMLButtonElement>('.zippio-zia-actions__register:not([hidden])');
    const waitlistUiOpen =
      (config.mode === 'plugin' && handoff.isPluginWaitlistOfferOpen()) || config.mode === 'website';
    if (register && waitlistUiOpen && !getSending()) {
      handoff.setDismissWaitlistOfferOnPanelClose(false);
      panelOpen.setOpen(true);
      handoff.openInlineWaitlistForm(register);
      return;
    }

    const quoteYes = target.closest<HTMLButtonElement>('.zippio-zia-actions__quote:not([hidden])');
    if (quoteYes && config.mode === 'website' && !getSending()) {
      const quoteBlock = quoteYes.closest<HTMLElement>('.zippio-zia-actions__website-quote');
      panelOpen.setOpen(true);
      handoff.openInlineQuoteForm(quoteBlock);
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

  transcript.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || isHandoffFormTemplate(form)) {
      return;
    }

    if (form.classList.contains('zippio-zia-waitlist')) {
      event.preventDefault();
      const pluginWaitlist = config.mode === 'plugin' && handoff.isPluginWaitlistOfferOpen();
      const websiteWaitlist = config.mode === 'website';
      if ((!pluginWaitlist && !websiteWaitlist) || getSending()) {
        return;
      }

      const name = form.querySelector<HTMLInputElement>('.zippio-zia-waitlist__name');
      const business = form.querySelector<HTMLInputElement>('.zippio-zia-waitlist__business');
      const email = form.querySelector<HTMLInputElement>('.zippio-zia-waitlist__email');
      const phone = form.querySelector<HTMLInputElement>('.zippio-zia-waitlist__phone');
      const website = form.querySelector<HTMLInputElement>('.zippio-zia-waitlist__website');
      const submitButton = form.querySelector<HTMLButtonElement>('.zippio-zia-waitlist__submit');
      if (!name || !business || !email || !phone || !website || !submitButton) {
        return;
      }

      void (async () => {
        setSending(true);
        submitButton.disabled = true;

        try {
          const values = {
            permission: true,
            name: name.value.trim(),
            business: business.value.trim(),
            email: email.value.trim(),
            phone: phone.value.trim(),
            website: normalizeUserWebsiteInput(website.value),
          };

          const message =
            config.mode === 'website'
              ? await submitWebsiteWaitlist(config as ZiaWebsiteConfig, values)
              : await submitPluginWaitlist(config as ZiaPluginConfig, values);

          form.reset();
          handoff.closeInlineHandoffForms();
          if (config.mode === 'plugin') {
            handoff.closePluginWaitlistOffer();
          }
          appendMessage('assistant', message);
        } catch (error) {
          const message = error instanceof Error ? error.message : config.labels.errorGeneric;
          appendMessage('assistant', message);
          handoff.closeInlineHandoffForms({ restoreTriggers: true });
        } finally {
          setSending(false);
          submitButton.disabled = false;
        }
      })();
      return;
    }

    if (form.classList.contains('zippio-zia-quote')) {
      event.preventDefault();
      if (config.mode !== 'website' || getSending()) {
        return;
      }

      const name = form.querySelector<HTMLInputElement>('.zippio-zia-quote__name');
      const business = form.querySelector<HTMLInputElement>('.zippio-zia-quote__business');
      const email = form.querySelector<HTMLInputElement>('.zippio-zia-quote__email');
      const phone = form.querySelector<HTMLInputElement>('.zippio-zia-quote__phone');
      const website = form.querySelector<HTMLInputElement>('.zippio-zia-quote__website');
      const submitButton = form.querySelector<HTMLButtonElement>('.zippio-zia-quote__submit');
      if (!name || !business || !email || !phone || !website || !submitButton) {
        return;
      }

      void (async () => {
        setSending(true);
        submitButton.disabled = true;

        try {
          const values = {
            name: name.value.trim(),
            business: business.value.trim(),
            email: email.value.trim(),
            phone: phone.value.trim(),
            website: normalizeUserWebsiteInput(website.value),
          };

          const message = await submitWebsiteQuote(config as ZiaWebsiteConfig, values);
          form.reset();
          handoff.closeInlineHandoffForms();
          handoff.closeWebsiteQuoteOfferSession();
          appendMessage('assistant', message);
        } catch (error) {
          const message = error instanceof Error ? error.message : config.labels.errorGeneric;
          appendMessage('assistant', message);
        } finally {
          setSending(false);
          submitButton.disabled = false;
        }
      })();
    }
  });
}