import type { ZiaWidgetConfig } from './types';

export function createZiaWidgetMarkup(config: ZiaWidgetConfig): string {
  const licensed = config.mode === 'website' || config.licensed;
  const licenseHidden = licensed ? ' hidden' : '';
  const licenseHiddenClass = licensed ? ' zippio-zia-license-notice--hidden' : '';

  return `
    <button type="button" class="zippio-zia-launcher" aria-expanded="false" aria-controls="zippio-zia-panel">
      ${escapeHtml(config.labels.launcher)}
    </button>
    <button type="button" class="zippio-zia-need-help zippio-zia-need-help--hidden" hidden>
      ${escapeHtml(config.labels.needHelp)}
    </button>
    <section id="zippio-zia-panel" class="zippio-zia-panel zippio-zia-panel--hidden" aria-label="Zia chat" hidden>
      <header class="zippio-zia-panel__header">
        <img class="zippio-zia-panel__photo" src="${escapeAttr(config.photoUrl)}" alt="" width="40" height="40" decoding="async" />
        <div class="zippio-zia-panel__title">
          <span class="zippio-zia-panel__name">Zia AI</span>
        </div>
        <button type="button" class="zippio-zia-panel__close" aria-label="Close chat">×</button>
      </header>
      <div class="zippio-zia-panel__body">
        <div class="zippio-zia-transcript" role="log" aria-live="polite"></div>
        <p class="zippio-zia-license-notice${licenseHiddenClass}"${licenseHidden}></p>
      </div>
      <footer class="zippio-zia-actions zippio-zia-actions--templates" hidden aria-hidden="true">
        <div class="zippio-zia-actions__website-quote zippio-zia-actions__website-quote--hidden" hidden>
          <p class="zippio-zia-actions__website-quote-prompt">${escapeHtml(config.labels.websiteQuotePrompt)}</p>
          <div class="zippio-zia-actions__website-quote-buttons">
            <button type="button" class="zippio-zia-actions__quote zippio-zia-actions__quote--hidden" hidden>${escapeHtml(config.labels.websiteQuoteYes)}</button>
            <button type="button" class="zippio-zia-actions__quote-no zippio-zia-actions__quote-no--hidden" hidden>${escapeHtml(config.labels.websiteQuoteNo)}</button>
          </div>
        </div>
        <button type="button" class="zippio-zia-actions__register zippio-zia-actions__register--hidden" hidden>${escapeHtml(config.labels.registerInterest)}</button>
        <a class="zippio-zia-actions__install zippio-zia-actions__install--hidden" href="${escapeAttr(config.installUrl)}" target="_blank" rel="noopener noreferrer" hidden>${escapeHtml(config.labels.install)}</a>
        <a class="zippio-zia-actions__contact zippio-zia-actions__contact--hidden" href="${escapeAttr(config.contactUrl)}" target="_blank" rel="noopener noreferrer" hidden>${escapeHtml(config.labels.contact)}</a>
        <a class="zippio-zia-actions__websites zippio-zia-actions__websites--hidden" href="${escapeAttr(config.websitesSeoUrl)}" target="_blank" rel="noopener noreferrer" hidden>${escapeHtml(config.labels.websitesSeo)}</a>
        <a class="zippio-zia-actions__support zippio-zia-actions__support--hidden" href="${escapeAttr(config.supportUrl)}" hidden>${escapeHtml(config.labels.support)}</a>
        <form class="zippio-zia-waitlist zippio-zia-waitlist--hidden" hidden>
          <label class="zippio-zia-waitlist__field">
            <span class="zippio-zia-waitlist__field-label">${escapeHtml(config.labels.waitlistName)}</span>
            <input type="text" class="zippio-zia-waitlist__name" required autocomplete="name" />
          </label>
          <label class="zippio-zia-waitlist__field">
            <span class="zippio-zia-waitlist__field-label">${escapeHtml(config.labels.waitlistBusiness)}</span>
            <input type="text" class="zippio-zia-waitlist__business" required autocomplete="organization" />
          </label>
          <label class="zippio-zia-waitlist__field">
            <span class="zippio-zia-waitlist__field-label">${escapeHtml(config.labels.waitlistEmail)}</span>
            <input type="email" class="zippio-zia-waitlist__email" required autocomplete="email" />
          </label>
          <label class="zippio-zia-waitlist__field">
            <span class="zippio-zia-waitlist__field-label">${escapeHtml(config.labels.waitlistPhone)}</span>
            <input type="tel" class="zippio-zia-waitlist__phone" required autocomplete="tel" />
          </label>
          <label class="zippio-zia-waitlist__field">
            <span class="zippio-zia-waitlist__field-label">${escapeHtml(config.labels.waitlistWebsite)}</span>
            <input
              type="text"
              class="zippio-zia-waitlist__website"
              required
              inputmode="url"
              autocomplete="url"
              autocapitalize="off"
              spellcheck="false"
            />
          </label>
          <div class="zippio-zia-waitlist__buttons">
            <button type="button" class="zippio-zia-waitlist__cancel">${escapeHtml(config.labels.waitlistCancel)}</button>
            <button type="submit" class="zippio-zia-waitlist__submit">${escapeHtml(config.labels.waitlistSubmit)}</button>
          </div>
        </form>
        <form class="zippio-zia-quote zippio-zia-quote--hidden" hidden>
          <label class="zippio-zia-quote__field">
            <span class="zippio-zia-quote__field-label">${escapeHtml(config.labels.waitlistName)}</span>
            <input type="text" class="zippio-zia-quote__name" required autocomplete="name" />
          </label>
          <label class="zippio-zia-quote__field">
            <span class="zippio-zia-quote__field-label">${escapeHtml(config.labels.waitlistBusiness)}</span>
            <input type="text" class="zippio-zia-quote__business" required autocomplete="organization" />
          </label>
          <label class="zippio-zia-quote__field">
            <span class="zippio-zia-quote__field-label">${escapeHtml(config.labels.waitlistEmail)}</span>
            <input type="email" class="zippio-zia-quote__email" required autocomplete="email" />
          </label>
          <label class="zippio-zia-quote__field">
            <span class="zippio-zia-quote__field-label">${escapeHtml(config.labels.waitlistPhone)}</span>
            <input type="tel" class="zippio-zia-quote__phone" required autocomplete="tel" />
          </label>
          <label class="zippio-zia-quote__field">
            <span class="zippio-zia-quote__field-label">${escapeHtml(config.labels.quoteCurrentWebsite)}</span>
            <input
              type="text"
              class="zippio-zia-quote__website"
              required
              inputmode="url"
              autocomplete="url"
              autocapitalize="off"
              spellcheck="false"
            />
          </label>
          <div class="zippio-zia-quote__buttons">
            <button type="button" class="zippio-zia-quote__cancel">${escapeHtml(config.labels.quoteCancel)}</button>
            <button type="submit" class="zippio-zia-quote__submit">${escapeHtml(config.labels.quoteSubmit)}</button>
          </div>
        </form>
      </footer>
      <div class="zippio-zia-composer">
        <div class="zippio-zia-composer__field">
          <textarea
            class="zippio-zia-composer__input"
            rows="2"
            placeholder="${escapeAttr(config.labels.composerPlaceholder)}"
            aria-label="${escapeAttr(config.labels.composerPlaceholder)}"
            data-licensed="${licensed ? 'true' : 'false'}"
            ${licensed ? '' : 'disabled'}
          ></textarea>
          <button
            type="button"
            class="zippio-zia-composer__send"
            data-licensed="${licensed ? 'true' : 'false'}"
            ${licensed ? '' : 'disabled'}
            aria-label="${escapeAttr(config.labels.send)}"
          >
            <svg class="zippio-zia-composer__send-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
              <polyline points="9 10 4 15 9 20"></polyline>
              <path d="M20 4v7a4 4 0 0 1-4 4H4"></path>
            </svg>
          </button>
        </div>
        <div class="zippio-zia-composer__previews zippio-zia-composer__previews--hidden" hidden></div>
        <div class="zippio-zia-composer__actions">
          <input
            type="file"
            class="zippio-zia-composer__file"
            accept="image/jpeg,image/png,image/webp"
            multiple
            hidden
          />
          <button type="button" class="zippio-zia-composer__attach" data-licensed="${licensed ? 'true' : 'false'}" ${licensed ? '' : 'disabled'} aria-label="${escapeAttr(config.labels.attachScreenshot)}">
            <svg class="zippio-zia-composer__attach-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
              <path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"></path>
            </svg>
          </button>
        </div>
      </div>
    </section>
  `;
}

function escapeHtml(value: string): string {
  return value
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;');
}

function escapeAttr(value: string): string {
  return escapeHtml(value);
}