import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, join } from 'node:path';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { createZiaAttachmentStack } from '../../common/zia-widget/src/attachments';
import { normalizeChatReply, peelModelCompletionCandidate } from '../../common/zia-widget/src/chat-reply';
import { sendPluginMessage } from '../../common/zia-widget/src/plugin-boot';
import { submitPluginWaitlist } from '../../common/zia-widget/src/waitlist-handoff';
import { sendWebsiteMessage } from '../../common/zia-widget/src/website-boot';
import { ZIA_CHAT_HISTORY_MAX_TURNS } from '../../common/zia-widget/src/widget-constants';
import { pushChatHistoryTurn, trimChatHistoryInPlace } from '../../common/zia-widget/src/widget-utils';
import { ZIA_SCREENSHOT_MAX_COUNT } from '../../common/zia-widget/src/screenshot';
import {
  formatWebsiteBootDiagnostic,
  mountWebsiteWidgetBootFailure,
} from '../../common/zia-widget/src/website-boot-failure';
import { parseLocalizedBoolean } from '../../common/zia-widget/src/localized-boolean';
import { createZiaWidgetRoot, mountZiaWidget, openZiaWidgetPanel } from '../../common/zia-widget/src/widget';
import { websiteQuoteClosedStorageKey } from '../../common/zia-widget/src/website-boot';
import {
  formatScreenshotsAttached,
  normalizeUserWebsiteInput,
} from '../../common/zia-widget/src/widget-utils';
import type { ZiaWebsiteConfig } from '../../common/zia-widget/src/types';
import type { ZiaPluginConfig } from '../../common/zia-widget/src/types';

const ziaWidgetDir = join(dirname(fileURLToPath(import.meta.url)), '../../common/zia-widget/src');

function queryVisibleInTranscript<T extends Element>(selector: string): T | null {
  const transcript = document.querySelector('.zippio-zia-transcript');
  if (!transcript) {
    return null;
  }

  return [...transcript.querySelectorAll<T>(selector)].find((node) => !node.hidden) ?? null;
}

function countVisibleInTranscript(selector: string): number {
  const transcript = document.querySelector('.zippio-zia-transcript');
  if (!transcript) {
    return 0;
  }

  return [...transcript.querySelectorAll(selector)].filter((node) => !(node as HTMLElement).hidden).length;
}

function readZiaWidgetSources(): string {
  const files = [
    'after-setup-intro-storage.ts',
    'attachments.ts',
    'chat-reply.ts',
    'chat-submit.ts',
    'fetch-json.ts',
    'handoff-forms.ts',
    'handoff-state.ts',
    'inline-message-actions.ts',
    'handoff.ts',
    'main.ts',
    'markup.ts',
    'plugin-admin-error-text.ts',
    'plugin-boot.ts',
    'plugin-shell.ts',
    'quote-handoff.ts',
    'screenshot.ts',
    'styles.scss',
    'support-label.ts',
    'waitlist-handoff.ts',
    'website-boot-failure.ts',
    'website-boot.ts',
    'widget-constants.ts',
    'widget-dom.ts',
    'widget-transcript.ts',
    'widget-utils.ts',
    'widget.ts',
    'wire-widget.ts',
  ];
  return files.map((file) => readFileSync(join(ziaWidgetDir, file), 'utf8')).join('\n');
}

describe('parseLocalizedBoolean', () => {
  it('accepts boolean and wp_localize-style scalar values', () => {
    expect(parseLocalizedBoolean(true)).toBe(true);
    expect(parseLocalizedBoolean(1)).toBe(true);
    expect(parseLocalizedBoolean('1')).toBe(true);
    expect(parseLocalizedBoolean(false)).toBe(false);
    expect(parseLocalizedBoolean(0)).toBe(false);
    expect(parseLocalizedBoolean('0')).toBe(false);
    expect(parseLocalizedBoolean(undefined)).toBe(false);
  });
});

describe('Zia widget', () => {
  const baseConfig: ZiaPluginConfig = {
    mode: 'plugin',
    photoUrl: 'https://example.com/wp-content/plugins/zippio/wp/assets/zia-widget/assets/zia-abc.webp',
    ajaxUrl: '/wp-admin/admin-ajax.php',
    ajaxAction: 'zippio_zia_chat',
    waitlistAjaxAction: 'zippio_zia_waitlist',
    nonce: 'test-nonce',
    licensed: true,
    shellMode: 'setup',
    firstOpenLine: '',
    afterSetupIntro: {
      congratulations: 'Setup complete.',
      waitlist_mention:
        'Coming soon, I can answer your phone too, so missed calls become ServiceM8 jobs as well. Want to be first to know?',
    },
    afterSetupIntroPlayed: false,
    introMarkAjaxAction: 'zippio_zia_after_setup_intro_played',
    waitlistOfferClosed: false,
    waitlistCloseAjaxAction: 'zippio_zia_waitlist_offer_closed',
    installUrl: 'https://checkout.example.com/install',
    contactUrl: '',
    websitesSeoUrl: '',
    supportUrl: 'mailto:support@zippio.com.au',
    labels: {
      launcher: 'Chat with Zia',
      aiLabel: 'Zia · AI',
      composerPlaceholder: 'Type your message…',
      attachScreenshot: 'Attach screenshot',
      screenshotAttached: 'Screenshot attached',
      screenshotsAttached: '%d screenshots attached',
      screenshotInvalid: 'Use a JPEG, PNG, or WebP image up to 5 MB.',
      screenshotTooMany: 'You can attach up to %d screenshots at a time.',
      send: 'Send',
      install: 'Book and pay for an install',
      contact: 'Contact us',
      websitesSeo: 'Websites & SEO',
      support: 'Email support',
      licenseRequired: 'Activate your licence to chat with Zia.',
      sending: 'Sending…',
      assistantTyping: 'Zia is typing',
      errorGeneric: 'Something went wrong. Try again.',
      needHelp: 'Need help?',
      registerInterest: 'Register interest',
      waitlistName: 'Your name',
      waitlistBusiness: 'Business name',
      waitlistEmail: 'Email',
      waitlistPhone: 'Phone',
      waitlistWebsite: 'Website',
      waitlistSubmit: 'Send my details',
      waitlistCancel: 'Cancel',
      websiteQuotePrompt: 'Interested in a new website? From $1,500.',
      websiteQuoteYes: 'Yes',
      websiteQuoteNo: 'No',
      quoteCurrentWebsite: 'Current website address',
      quoteSubmit: 'Request quote',
      quoteCancel: 'Cancel',
      websiteQuoteNoTuneUp:
        'No worries. WordPress Tune-up is $299 and Professional Install is $299, GST included each. Tap the Install button in this chat to book, or Contact us if you prefer.',
      websiteQuoteNoTuneUpWithoutInstall:
        'No worries. WordPress Tune-up is $299 and Professional Install is $299, GST included each. Tap Contact us in this chat if you would like our team to help.',
    },
  };

  function websiteConfig(overrides: Partial<ZiaWebsiteConfig> = {}): ZiaWebsiteConfig {
    return {
      mode: 'website',
      photoUrl: baseConfig.photoUrl,
      proxyBaseUrl: 'https://proxy.example.com',
      visitorId: 'visitor-1',
      visitorToken: 'token-1',
      licensed: true,
      installUrl: 'https://checkout.example.com/install',
      contactUrl: 'https://zippio.com.au/contact/',
      websitesSeoUrl: 'https://zippio.com.au/websites-seo/',
      supportUrl: 'mailto:support@zippio.com.au',
      firstOpenLine: '',
      labels: baseConfig.labels,
      ...overrides,
    };
  }

  function afterSetupPluginConfig(overrides: Partial<ZiaPluginConfig> = {}): ZiaPluginConfig {
    return {
      ...baseConfig,
      shellMode: 'after_setup',
      afterSetupIntroPlayed: true,
      ...overrides,
    };
  }

  beforeEach(() => {
    vi.useRealTimers();
    document.body.innerHTML = '';
    window.localStorage.removeItem('zippio_zia_after_setup_intro_v1');
    window.localStorage.removeItem(websiteQuoteClosedStorageKey('visitor-1'));
    window.localStorage.removeItem(websiteQuoteClosedStorageKey('visitor-2'));
    vi.restoreAllMocks();
  });

  it('shows a typing indicator while waiting for the assistant reply', async () => {
    let completeFetch!: (value: unknown) => void;
    const fetchMock = vi.fn().mockImplementation(
      () =>
        new Promise((resolve) => {
          completeFetch = resolve;
        }),
    );
    vi.stubGlobal('fetch', fetchMock);

    mountZiaWidget(baseConfig);
    document.querySelector<HTMLButtonElement>('.zippio-zia-launcher')!.click();
    document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!.value = 'Hello';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      expect(document.querySelector('.zippio-zia-message--typing')).not.toBeNull();
    });

    completeFetch({
      ok: true,
      json: async () => ({
        success: true,
        data: { reply: 'Here is help.', handoff: null },
      }),
    });

    await vi.waitFor(() => {
      expect(document.querySelector('.zippio-zia-message--typing')).toBeNull();
      expect(document.querySelector('.zippio-zia-transcript')!.textContent).toContain('Here is help.');
    });
  });

  it('shows the install action when a checkout URL is set without an install handoff', async () => {
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({
        success: true,
        data: { reply: 'Here is help.', handoff: 'waitlist' },
      }),
    });
    vi.stubGlobal('fetch', fetchMock);

    mountZiaWidget({ ...baseConfig, shellMode: 'after_setup', afterSetupIntroPlayed: true });
    document.querySelector<HTMLButtonElement>('.zippio-zia-need-help')!.click();
    document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!.value = 'Hi';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      expect(fetchMock).toHaveBeenCalled();
    });

    const installLink = queryVisibleInTranscript<HTMLAnchorElement>('.zippio-zia-actions__install')!;
    expect(installLink.classList.contains('zippio-zia-actions__install--handoff')).toBe(false);
  });

  it('hides the install action when the install URL is empty', () => {
    mountZiaWidget({ ...baseConfig, installUrl: '' });
    document.querySelector<HTMLButtonElement>('.zippio-zia-launcher')!.click();

    expect(document.querySelector<HTMLAnchorElement>('.zippio-zia-actions__install')!.hidden).toBe(true);
  });

  it('keeps the install link visible when chat returns handoff install', async () => {
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({
        success: true,
        data: { reply: 'Ready to book install?', handoff: 'install' },
      }),
    });
    vi.stubGlobal('fetch', fetchMock);

    mountZiaWidget(baseConfig);
    document.querySelector<HTMLButtonElement>('.zippio-zia-launcher')!.click();

    document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!.value = 'Install please';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      const installLink = queryVisibleInTranscript<HTMLAnchorElement>('.zippio-zia-actions__install');
      expect(installLink?.classList.contains('zippio-zia-actions__install--handoff')).toBe(true);
    });
  });

  it('keeps install handoff emphasis after a follow-up reply with handoff null', async () => {
    const fetchMock = vi
      .fn()
      .mockResolvedValueOnce({
        ok: true,
        json: async () => ({
          success: true,
          data: { reply: 'Ready to book install?', handoff: 'install' },
        }),
      })
      .mockResolvedValueOnce({
        ok: true,
        json: async () => ({
          success: true,
          data: { reply: 'Anything else?', handoff: null },
        }),
      });
    vi.stubGlobal('fetch', fetchMock);

    mountZiaWidget(baseConfig);
    document.querySelector<HTMLButtonElement>('.zippio-zia-launcher')!.click();

    document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!.value = 'Install please';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      expect(fetchMock.mock.calls.length).toBe(1);
    });
    await vi.waitFor(() => {
      expect(document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.disabled).toBe(false);
    });

    const installLink = queryVisibleInTranscript<HTMLAnchorElement>('.zippio-zia-actions__install')!;
    expect(installLink.classList.contains('zippio-zia-actions__install--handoff')).toBe(true);

    document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!.value = 'Thanks';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      expect(fetchMock.mock.calls.length).toBe(2);
    });

    expect(installLink.classList.contains('zippio-zia-actions__install--handoff')).toBe(true);
  });

  it('shows Websites & SEO action when website chat returns handoff websites_seo', async () => {
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({
        reply: 'Zippio needs WordPress — tap Websites & SEO below.',
        handoff: 'websites_seo',
      }),
    });
    vi.stubGlobal('fetch', fetchMock);

    mountZiaWidget(websiteConfig({ firstOpenLine: '' }));
    document.querySelector<HTMLButtonElement>('.zippio-zia-launcher')!.click();

    document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!.value = 'I have no website';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      const websitesLink = queryVisibleInTranscript<HTMLAnchorElement>('.zippio-zia-actions__websites');
      expect(websitesLink?.classList.contains('zippio-zia-actions__websites--handoff')).toBe(true);
      expect(websitesLink?.href).toContain('/websites-seo/');
    });
  });

  it('clears install handoff emphasis when the install link is clicked', async () => {
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({
        success: true,
        data: { reply: 'Ready to book install?', handoff: 'install' },
      }),
    });
    vi.stubGlobal('fetch', fetchMock);

    mountZiaWidget(baseConfig);
    document.querySelector<HTMLButtonElement>('.zippio-zia-launcher')!.click();
    document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!.value = 'Install please';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    let installLink!: HTMLAnchorElement;
    await vi.waitFor(() => {
      installLink = queryVisibleInTranscript<HTMLAnchorElement>('.zippio-zia-actions__install')!;
      expect(installLink.classList.contains('zippio-zia-actions__install--handoff')).toBe(true);
    });

    installLink.dispatchEvent(new MouseEvent('click', { bubbles: true }));
    expect(installLink.classList.contains('zippio-zia-actions__install--handoff')).toBe(false);
  });

  it('hides install when install URL is empty even if chat returns handoff install', async () => {
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({
        success: true,
        data: { reply: 'Ready to book install?', handoff: 'install' },
      }),
    });
    vi.stubGlobal('fetch', fetchMock);

    mountZiaWidget({ ...baseConfig, installUrl: '' });
    document.querySelector<HTMLButtonElement>('.zippio-zia-launcher')!.click();

    document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!.value = 'Install please';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      expect(fetchMock).toHaveBeenCalled();
    });

    expect(document.querySelector<HTMLAnchorElement>('.zippio-zia-actions__install')!.hidden).toBe(true);
  });

  it('shows Email support in the footer support link label', () => {
    mountZiaWidget(baseConfig);
    const support = document.querySelector<HTMLAnchorElement>('.zippio-zia-actions__support')!;
    expect(support.textContent).toBe('Email support');
  });

  it('hides register interest and website quote actions by default', () => {
    mountZiaWidget(baseConfig);
    document.querySelector<HTMLButtonElement>('.zippio-zia-launcher')!.click();

    expect(queryVisibleInTranscript('.zippio-zia-actions__register')).toBeNull();
    expect(queryVisibleInTranscript('.zippio-zia-actions__quote')).toBeNull();
    expect(queryVisibleInTranscript('.zippio-zia-actions__quote-no')).toBeNull();
    expect(queryVisibleInTranscript('.zippio-zia-actions__install')).toBeNull();
    expect(queryVisibleInTranscript('.zippio-zia-actions__support')).toBeNull();
    const actionTemplates = document.querySelector<HTMLElement>('.zippio-zia-actions--templates')!;
    expect(actionTemplates.hidden).toBe(true);
  });

  it('does not render a waitlist permission checkbox', () => {
    mountZiaWidget(baseConfig);
    document.querySelector<HTMLButtonElement>('.zippio-zia-launcher')!.click();

    expect(document.querySelector('.zippio-zia-waitlist__permission-input')).toBeNull();
  });

  it('shows register interest CTA copy on the footer button after waitlist handoff', async () => {
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({
        success: true,
        data: { reply: 'Ask about the waitlist.', handoff: 'waitlist' },
      }),
    });
    vi.stubGlobal('fetch', fetchMock);

    mountZiaWidget(afterSetupPluginConfig());
    document.querySelector<HTMLButtonElement>('.zippio-zia-need-help')!.click();
    const register = document.querySelector<HTMLButtonElement>('.zippio-zia-actions__register')!;
    expect(register.hidden).toBe(false);
    expect(register.textContent).toBe('Register interest');

    document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!.value = 'Receptionist?';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      expect(fetchMock).toHaveBeenCalled();
    });
    expect(register.hidden).toBe(false);
  });

  it('hides register interest when waitlistOfferClosed is true', async () => {
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({
        success: true,
        data: { reply: 'Ask about the waitlist.', handoff: 'waitlist' },
      }),
    });
    vi.stubGlobal('fetch', fetchMock);

    mountZiaWidget({
      ...baseConfig,
      shellMode: 'after_setup',
      afterSetupIntroPlayed: true,
      waitlistOfferClosed: true,
    });
    document.querySelector<HTMLButtonElement>('.zippio-zia-need-help')!.click();

    document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!.value = 'Receptionist?';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      expect(fetchMock).toHaveBeenCalled();
    });

    expect(document.querySelector<HTMLButtonElement>('.zippio-zia-actions__register')!.hidden).toBe(true);
  });

  it('submits waitlist with permission true without a permission checkbox', async () => {
    const fetchMock = vi
      .fn()
      .mockResolvedValueOnce({
        ok: true,
        json: async () => ({
          success: true,
          data: { message: 'Thanks — we will be in touch.' },
        }),
      })
      .mockResolvedValueOnce({
        ok: true,
        json: async () => ({ success: true, data: { closed: true } }),
      });
    vi.stubGlobal('fetch', fetchMock);

    mountZiaWidget(afterSetupPluginConfig());
    document.querySelector<HTMLButtonElement>('.zippio-zia-need-help')!.click();

    document.querySelector<HTMLButtonElement>('.zippio-zia-actions__register')!.click();
    document.querySelector<HTMLInputElement>('.zippio-zia-waitlist__name')!.value = 'Alex';
    document.querySelector<HTMLInputElement>('.zippio-zia-waitlist__business')!.value = 'Acme';
    document.querySelector<HTMLInputElement>('.zippio-zia-waitlist__email')!.value = 'alex@example.com';
    document.querySelector<HTMLInputElement>('.zippio-zia-waitlist__phone')!.value = '0400000000';
    document.querySelector<HTMLInputElement>('.zippio-zia-waitlist__website')!.value = 'https://example.com';
    document.querySelector<HTMLButtonElement>('.zippio-zia-waitlist__submit')!.click();

    await vi.waitFor(() => {
      expect(fetchMock.mock.calls.length).toBeGreaterThanOrEqual(2);
    });

    const waitlistCall = fetchMock.mock.calls.find(([, init]) => {
      return init.body instanceof FormData && (init.body as FormData).get('action') === 'zippio_zia_waitlist';
    });
    expect(waitlistCall).toBeDefined();
    const [, waitlistInit] = waitlistCall as [string, RequestInit];
    expect((waitlistInit.body as FormData).get('permission')).toBe('1');

    await vi.waitFor(() => {
      const closeCall = fetchMock.mock.calls.find(([, init]) => {
        return (
          init.body instanceof FormData &&
          (init.body as FormData).get('action') === 'zippio_zia_waitlist_offer_closed'
        );
      });
      expect(closeCall).toBeDefined();
    });
    expect(document.querySelector<HTMLButtonElement>('.zippio-zia-actions__register')!.hidden).toBe(true);

    fetchMock.mockResolvedValueOnce({
      ok: true,
      json: async () => ({
        success: true,
        data: { reply: 'Any waitlist news?', handoff: 'waitlist' },
      }),
    });

    await vi.waitFor(() => {
      expect(document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.disabled).toBe(false);
    });

    document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!.value = 'Later?';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      expect(fetchMock.mock.calls.length).toBeGreaterThanOrEqual(3);
    });
    expect(document.querySelector<HTMLButtonElement>('.zippio-zia-actions__register')!.hidden).toBe(true);
  });

  it('infers waitlist handoff on the website when the API omits handoff but mentions Register interest', async () => {
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({
        reply: 'Tap Register interest in this chat when you are ready.',
        handoff: null,
      }),
    });
    vi.stubGlobal('fetch', fetchMock);

    const root = mountZiaWidget(websiteConfig({ firstOpenLine: '' }));
    openZiaWidgetPanel(root);

    document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!.value = 'Simpro?';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      expect(queryVisibleInTranscript<HTMLButtonElement>('.zippio-zia-actions__register')).not.toBeNull();
    });
  });

  it('shows Email support on the website when the API infers support handoff', async () => {
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({
        reply: 'Our support team can help — tap Email support in this chat.',
        handoff: 'support',
      }),
    });
    vi.stubGlobal('fetch', fetchMock);

    const root = mountZiaWidget(websiteConfig({ firstOpenLine: '' }));
    openZiaWidgetPanel(root);

    document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!.value = 'Real person?';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      expect(queryVisibleInTranscript<HTMLAnchorElement>('.zippio-zia-actions__support')).not.toBeNull();
    });
  });

  it('shows register interest on the website after a waitlist handoff', async () => {
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({
        reply: 'Join the waitlist when ready.',
        handoff: 'waitlist',
      }),
    });
    vi.stubGlobal('fetch', fetchMock);

    const root = mountZiaWidget(websiteConfig({ firstOpenLine: '' }));
    openZiaWidgetPanel(root);

    document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!.value = 'Receptionist?';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      expect(queryVisibleInTranscript<HTMLButtonElement>('.zippio-zia-actions__register')).not.toBeNull();
    });
  });

  it('hides register interest during plugin setup after a waitlist handoff', async () => {
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({
        success: true,
        data: { reply: 'Ask about the waitlist.', handoff: 'waitlist' },
      }),
    });
    vi.stubGlobal('fetch', fetchMock);

    mountZiaWidget({ ...baseConfig, shellMode: 'setup' });
    document.querySelector<HTMLButtonElement>('.zippio-zia-launcher')!.click();

    document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!.value = 'Receptionist?';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      expect(fetchMock).toHaveBeenCalled();
    });

    expect(document.querySelector<HTMLButtonElement>('.zippio-zia-actions__register')!.hidden).toBe(true);
  });

  it('shows register interest after a waitlist handoff on plugin after setup', async () => {
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({
        success: true,
        data: { reply: 'Ask about the waitlist.', handoff: 'waitlist' },
      }),
    });
    vi.stubGlobal('fetch', fetchMock);

    mountZiaWidget(afterSetupPluginConfig());
    document.querySelector<HTMLButtonElement>('.zippio-zia-need-help')!.click();
    expect(document.querySelector<HTMLButtonElement>('.zippio-zia-actions__register')!.hidden).toBe(false);

    const input = document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!;
    input.value = 'Receptionist?';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      expect(fetchMock).toHaveBeenCalled();
    });
    expect(document.querySelector<HTMLButtonElement>('.zippio-zia-actions__register')!.hidden).toBe(false);
  });

  it('keeps register interest visible after a follow-up reply with handoff null on after setup', async () => {
    const fetchMock = vi
      .fn()
      .mockResolvedValueOnce({
        ok: true,
        json: async () => ({
          success: true,
          data: { reply: 'Ask about the waitlist.', handoff: 'waitlist' },
        }),
      })
      .mockResolvedValueOnce({
        ok: true,
        json: async () => ({
          success: true,
          data: { reply: 'Anything else I can help with?', handoff: null },
        }),
      });
    vi.stubGlobal('fetch', fetchMock);

    mountZiaWidget(afterSetupPluginConfig());
    document.querySelector<HTMLButtonElement>('.zippio-zia-need-help')!.click();

    document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!.value = 'Receptionist?';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      expect(fetchMock.mock.calls.length).toBe(1);
    });
    await vi.waitFor(() => {
      expect(document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.disabled).toBe(false);
    });

    document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!.value = 'Tell me more';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      expect(fetchMock.mock.calls.length).toBe(2);
    });

    expect(document.querySelector<HTMLButtonElement>('.zippio-zia-actions__register')!.hidden).toBe(false);
  });

  it('shows register interest after remount when after-setup intro already played', () => {
    mountZiaWidget(afterSetupPluginConfig());
    const register = document.querySelector<HTMLButtonElement>('.zippio-zia-actions__register')!;
    expect(register.hidden).toBe(false);

    document.querySelector<HTMLButtonElement>('.zippio-zia-need-help')!.click();
    expect(register.hidden).toBe(false);
  });

  it('hides register interest on remount when waitlist offer was closed', () => {
    mountZiaWidget(afterSetupPluginConfig({ waitlistOfferClosed: true }));
    expect(document.querySelector<HTMLButtonElement>('.zippio-zia-actions__register')!.hidden).toBe(true);
  });

  it('shows after-setup greeting when waitlist was closed and transcript is empty', () => {
    const firstOpenLine = 'Need a hand with Zippio or ServiceM8? Tell me what you’re working on.';
    mountZiaWidget(
      afterSetupPluginConfig({
        waitlistOfferClosed: true,
        firstOpenLine,
      }),
    );

    expect(document.querySelectorAll('.zippio-zia-message--assistant').length).toBe(0);

    document.querySelector<HTMLButtonElement>('.zippio-zia-need-help')!.click();

    const bodies = [...document.querySelectorAll('.zippio-zia-message--assistant .zippio-zia-message__body')].map(
      (node) => node.textContent,
    );
    expect(bodies).toEqual([firstOpenLine]);
  });

  it('formats multi-screenshot attachment labels from localized %d templates', () => {
    expect(formatScreenshotsAttached('%d screenshots attached', 3)).toBe('3 screenshots attached');
    expect(formatScreenshotsAttached('Anexos: %d', 2)).toBe('Anexos: 2');
  });

  it('normalizes visitor website input without a scheme', () => {
    expect(normalizeUserWebsiteInput('mysite.com.au')).toBe('https://mysite.com.au');
    expect(normalizeUserWebsiteInput('  https://example.com ')).toBe('https://example.com');
    expect(normalizeUserWebsiteInput('http://legacy.test')).toBe('http://legacy.test');
  });

  it('caps pending screenshots at the server maximum', async () => {
    const previews = document.createElement('div');
    const stack = createZiaAttachmentStack(previews, () => false);
    const onLimitExceeded = vi.fn();
    const onInvalid = vi.fn();
    const files = Array.from({ length: ZIA_SCREENSHOT_MAX_COUNT + 2 }, (_, index) =>
      new File([new Uint8Array([1])], `shot-${index}.png`, { type: 'image/png' }),
    );

    await stack.addFiles(files, { onInvalid, onLimitExceeded });

    expect(stack.getFiles()).toHaveLength(ZIA_SCREENSHOT_MAX_COUNT);
    expect(onLimitExceeded).toHaveBeenCalledTimes(1);
    expect(onInvalid).not.toHaveBeenCalled();
  });

  it('reports limit when adding files onto a full attachment stack', async () => {
    const previews = document.createElement('div');
    const stack = createZiaAttachmentStack(previews, () => false);
    const fill = Array.from({ length: ZIA_SCREENSHOT_MAX_COUNT }, (_, index) =>
      new File([new Uint8Array([1])], `full-${index}.png`, { type: 'image/png' }),
    );
    await stack.addFiles(fill, { onInvalid: vi.fn(), onLimitExceeded: vi.fn() });

    const onLimitExceeded = vi.fn();
    await stack.addFiles([new File([new Uint8Array([1])], 'extra.png', { type: 'image/png' })], {
      onInvalid: vi.fn(),
      onLimitExceeded,
    });

    expect(stack.getFiles()).toHaveLength(ZIA_SCREENSHOT_MAX_COUNT);
    expect(onLimitExceeded).toHaveBeenCalledTimes(1);
  });

  it('exposes handoff from the plugin ajax success payload', async () => {
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({
        success: true,
        data: { reply: 'Join the waitlist when ready.', handoff: 'waitlist' },
      }),
    });
    vi.stubGlobal('fetch', fetchMock);

    const result = await sendPluginMessage(baseConfig, 'Tell me about the receptionist', []);
    expect(result).toEqual({ reply: 'Join the waitlist when ready.', handoff: 'waitlist' });
  });

  it('unwraps structured JSON when the proxy passes through an unparsed model reply', () => {
    const inner = 'Thanks for that — PHP 8.3 is all good.';
    const malformed = `{"reply":"${inner}","handoff`;

    expect(normalizeChatReply(malformed, null)).toEqual({ reply: inner, handoff: null });
  });

  it('unwraps valid structured JSON in reply and keeps top-level handoff', () => {
    const payload = JSON.stringify({ reply: 'Book install?', handoff: 'install' });

    expect(normalizeChatReply(payload, null)).toEqual({ reply: 'Book install?', handoff: 'install' });
    expect(normalizeChatReply(payload, 'waitlist')).toEqual({ reply: 'Book install?', handoff: 'waitlist' });
  });

  it('unwraps markdown-fenced JSON model payloads', () => {
    const fenced = '```json\n{"reply":"Yes — we can help with setup.","handoff":"install"}\n```';

    expect(peelModelCompletionCandidate(fenced)).toBe(
      '{"reply":"Yes — we can help with setup.","handoff":"install"}',
    );
    expect(normalizeChatReply(fenced, null)).toEqual({
      reply: 'Yes — we can help with setup.',
      handoff: 'install',
    });
  });

  it('unwraps nested JSON when the reply field contains another envelope', () => {
    const nested = JSON.stringify({
      reply: JSON.stringify({
        reply: 'Zippio plugin install is a separate paid service — tap Install when you are ready.',
        handoff: 'install',
      }),
      handoff: 'install',
    });

    expect(normalizeChatReply(nested, null)).toEqual({
      reply: 'Zippio plugin install is a separate paid service — tap Install when you are ready.',
      handoff: 'install',
    });
  });

  it('shows assistant text instead of JSON when website chat reply is a truncated model payload', async () => {
    const inner =
      'Thanks for that — PHP 8.3 is all good, but WordPress 6.5 is below the 6.7.2 minimum.';
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({
        reply: `{"reply":"${inner}","handoff`,
        handoff: null,
        model_id: 'test-model',
      }),
    });
    vi.stubGlobal('fetch', fetchMock);

    const result = await sendWebsiteMessage(websiteConfig(), 'Hello', []);
    expect(result).toEqual({ reply: inner, handoff: null });
  });

  it('caps plugin chat history sent to admin-ajax', async () => {
    const longHistory = Array.from({ length: 20 }, (_, index) => ({
      role: 'user' as const,
      content: `Turn ${index}`,
    }));
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({
        success: true,
        data: { reply: 'ok' },
      }),
    });
    vi.stubGlobal('fetch', fetchMock);

    await sendPluginMessage(baseConfig, 'Next', longHistory);

    const [, init] = fetchMock.mock.calls[0] as [string, RequestInit];
    const parsed = JSON.parse(String((init.body as FormData).get('history'))) as Array<{ content: string }>;
    expect(parsed).toHaveLength(ZIA_CHAT_HISTORY_MAX_TURNS);
    expect(parsed[0]?.content).toBe(`Turn ${20 - ZIA_CHAT_HISTORY_MAX_TURNS}`);
    expect(parsed[ZIA_CHAT_HISTORY_MAX_TURNS - 1]?.content).toBe('Turn 19');
  });

  it('caps website chat history sent to the proxy', async () => {
    const longHistory = Array.from({ length: 20 }, (_, index) => ({
      role: 'assistant' as const,
      content: `Turn ${index}`,
    }));
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({ reply: 'ok', handoff: null }),
    });
    vi.stubGlobal('fetch', fetchMock);

    await sendWebsiteMessage(websiteConfig(), 'Next', longHistory);

    const [, init] = fetchMock.mock.calls[0] as [string, RequestInit];
    const parsed = JSON.parse(String((init.body as FormData).get('history'))) as Array<{ content: string }>;
    expect(parsed).toHaveLength(ZIA_CHAT_HISTORY_MAX_TURNS);
    expect(parsed[0]?.content).toBe(`Turn ${20 - ZIA_CHAT_HISTORY_MAX_TURNS}`);
  });

  it('maps invalid website chat JSON to the generic error label', async () => {
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => {
        throw new SyntaxError('Unexpected token');
      },
    });
    vi.stubGlobal('fetch', fetchMock);

    await expect(sendWebsiteMessage(websiteConfig(), 'Hello', [])).rejects.toThrow(
      baseConfig.labels.errorGeneric,
    );
  });

  it('surfaces proxy message from failed website chat responses', async () => {
    const fetchMock = vi.fn().mockResolvedValue({
      ok: false,
      json: async () => ({ message: 'Rate limit exceeded.' }),
    });
    vi.stubGlobal('fetch', fetchMock);

    await expect(sendWebsiteMessage(websiteConfig(), 'Hello', [])).rejects.toThrow('Rate limit exceeded.');
  });

  it('surfaces plugin waitlist ajax error messages', async () => {
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({
        success: false,
        data: { message: 'Email looks invalid.' },
      }),
    });
    vi.stubGlobal('fetch', fetchMock);

    await expect(
      submitPluginWaitlist(baseConfig, {
        permission: true,
        name: 'Alex',
        business: 'Alex Co',
        email: 'bad',
        phone: '0400 000 000',
        website: 'https://example.test',
      }),
    ).rejects.toThrow('Email looks invalid.');
  });

  it('surfaces plugin waitlist proxy errors from non-ok ajax responses', async () => {
    const fetchMock = vi.fn().mockResolvedValue({
      ok: false,
      json: async () => ({
        success: false,
        data: { message: 'Zia is temporarily unavailable. Please try again later.' },
      }),
    });
    vi.stubGlobal('fetch', fetchMock);

    await expect(
      submitPluginWaitlist(baseConfig, {
        permission: true,
        name: 'Alex',
        business: 'Alex Co',
        email: 'alex@example.test',
        phone: '0400 000 000',
        website: 'https://example.test',
      }),
    ).rejects.toThrow('Zia is temporarily unavailable. Please try again later.');
  });

  it('trimChatHistoryInPlace keeps only the most recent turns', () => {
    const history = Array.from({ length: 15 }, (_, index) => ({
      role: 'user' as const,
      content: `Turn ${index}`,
    }));
    trimChatHistoryInPlace(history);
    expect(history).toHaveLength(ZIA_CHAT_HISTORY_MAX_TURNS);
    expect(history[0]?.content).toBe(`Turn ${15 - ZIA_CHAT_HISTORY_MAX_TURNS}`);
    expect(history[history.length - 1]?.content).toBe('Turn 14');
  });

  it('pushChatHistoryTurn caps in-memory history after many turns', () => {
    const history: Array<{ role: 'user' | 'assistant'; content: string }> = [];
    for (let index = 0; index < 25; index += 1) {
      pushChatHistoryTurn(history, {
        role: index % 2 === 0 ? 'user' : 'assistant',
        content: `Turn ${index}`,
      });
    }
    expect(history).toHaveLength(ZIA_CHAT_HISTORY_MAX_TURNS);
    expect(history[0]?.content).toBe(`Turn ${25 - ZIA_CHAT_HISTORY_MAX_TURNS}`);
    expect(history[history.length - 1]?.content).toBe('Turn 24');
  });

  it('keeps in-memory plugin chat history bounded after many sends', async () => {
    let sendCount = 0;
    const fetchMock = vi.fn().mockImplementation(async () => {
      sendCount += 1;
      return {
        ok: true,
        json: async () => ({
          success: true,
          data: { reply: `Reply ${sendCount}`, handoff: null },
        }),
      };
    });
    vi.stubGlobal('fetch', fetchMock);

    const root = mountZiaWidget(baseConfig);
    openZiaWidgetPanel(root);
    const input = document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!;
    const sendBtn = document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!;

    const totalSends = ZIA_CHAT_HISTORY_MAX_TURNS + 8;
    for (let index = 0; index < totalSends; index += 1) {
      await vi.waitFor(() => {
        expect(sendBtn.disabled).toBe(false);
      });
      input.value = `Message ${index}`;
      sendBtn.click();
      await vi.waitFor(() => {
        expect(fetchMock.mock.calls.length).toBe(index + 1);
        expect(sendBtn.disabled).toBe(false);
      });
    }

    const [, init] = fetchMock.mock.calls[fetchMock.mock.calls.length - 1] as [string, RequestInit];
    const priorTurns = JSON.parse(String((init.body as FormData).get('history'))) as Array<{ content: string }>;
    expect(priorTurns.length).toBeGreaterThan(0);
    expect(priorTurns.length).toBeLessThanOrEqual(ZIA_CHAT_HISTORY_MAX_TURNS - 1);
    expect(priorTurns[priorTurns.length - 1]?.content).toBe(`Reply ${totalSends - 1}`);
  });

  it('uses zippio-zia-* classes and avoids theme classes such as z-call', () => {
    const root = createZiaWidgetRoot(baseConfig);
    expect(root.className).toContain('zippio-zia-root');
    expect(root.outerHTML).not.toMatch(/\bz-call\b/);
    expect(root.outerHTML).toMatch(/zippio-zia-/);
  });

  it('does not reference theme CSS or theme image URLs in widget sources', () => {
    const sources = readZiaWidgetSources();
    expect(sources).not.toMatch(/themes\/zippio/);
    expect(sources).not.toMatch(/get_theme_file_uri/);
    expect(sources).not.toMatch(/\bz-call\b/);
    expect(sources).not.toMatch(/style\.css/);
  });

  it('uses full-screen panel layout on narrow viewports when open', () => {
    const styles = readFileSync(join(ziaWidgetDir, 'styles.scss'), 'utf8');
    expect(styles).toMatch(/@media \(max-width: 767px\)/);
    expect(styles).toMatch(/&:not\(\.zippio-zia-panel--hidden\)/);
    expect(styles).toMatch(/position:\s*fixed/);
    expect(styles).toMatch(/min-height:\s*100dvh/);
  });

  it('posts error_text from visible Zippio admin notices on plugin chat send', async () => {
    document.body.innerHTML = `
      <div class="wrap zippio-admin">
        <div class="notice notice-error inline"><p>SMTP authentication failed.</p></div>
      </div>
    `;

    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({
        success: true,
        data: { reply: 'Try port 587 with TLS.' },
      }),
    });
    vi.stubGlobal('fetch', fetchMock);

    mountZiaWidget(baseConfig);
    document.querySelector<HTMLButtonElement>('.zippio-zia-launcher')!.click();

    const input = document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!;
    input.value = 'Email step failed';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      expect(fetchMock).toHaveBeenCalled();
    });

    const [, init] = fetchMock.mock.calls[0] as [string, RequestInit];
    expect(init.body).toBeInstanceOf(FormData);
    const formData = init.body as FormData;
    expect(formData.get('error_text')).toBe('SMTP authentication failed.');
  });

  it('posts an empty error_text when no admin error is visible', async () => {
    document.body.innerHTML = '<div class="wrap zippio-admin"></div>';

    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({
        success: true,
        data: { reply: 'Hi' },
      }),
    });
    vi.stubGlobal('fetch', fetchMock);

    mountZiaWidget(baseConfig);
    document.querySelector<HTMLButtonElement>('.zippio-zia-launcher')!.click();

    document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!.value = 'Hello';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      expect(fetchMock).toHaveBeenCalled();
    });

    const [, init] = fetchMock.mock.calls[0] as [string, RequestInit];
    expect((init.body as FormData).get('error_text')).toBe('');
  });

  it('posts chat to admin-ajax and never calls Anthropic', async () => {
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({
        success: true,
        data: { reply: 'Gday, step one is…' },
      }),
    });
    vi.stubGlobal('fetch', fetchMock);

    mountZiaWidget(baseConfig);
    const launcher = document.querySelector<HTMLButtonElement>('.zippio-zia-launcher')!;
    launcher.click();

    const input = document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!;
    input.value = 'Where do I start?';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      expect(fetchMock).toHaveBeenCalled();
    });

    const [url, init] = fetchMock.mock.calls[0] as [string, RequestInit];
    expect(url).toContain('admin-ajax.php');
    expect(init.method).toBe('POST');
    expect(init.body).toBeInstanceOf(FormData);
    expect(String(init.body)).not.toMatch(/anthropic/i);
    expect(fetchMock.mock.calls.every(([calledUrl]) => !String(calledUrl).includes('anthropic.com'))).toBe(true);
  });

  it('collapses to Need help? after the after-setup intro without replaying intro', async () => {
    window.localStorage.removeItem('zippio_zia_after_setup_intro_v1');

    const fetchMock = vi
      .fn()
      .mockResolvedValueOnce({
        ok: true,
        json: async () => ({ success: true, data: { played: true } }),
      })
      .mockResolvedValue({
        ok: true,
        json: async () => ({ success: true, data: { closed: true } }),
      });
    vi.stubGlobal('fetch', fetchMock);

    mountZiaWidget({ ...baseConfig, shellMode: 'after_setup', afterSetupIntroPlayed: false });

    const launcher = document.querySelector<HTMLButtonElement>('.zippio-zia-launcher')!;
    const needHelp = document.querySelector<HTMLButtonElement>('.zippio-zia-need-help')!;
    expect(launcher.hidden).toBe(true);
    expect(needHelp.hidden).toBe(false);

    await vi.waitFor(() => {
      expect(document.querySelectorAll('.zippio-zia-message--assistant').length).toBe(2);
    });

    const panel = document.querySelector<HTMLElement>('.zippio-zia-panel')!;
    expect(panel.hidden).toBe(true);

    expect(document.querySelector<HTMLButtonElement>('.zippio-zia-actions__register')!.hidden).toBe(false);
    expect(needHelp.hidden).toBe(false);
    expect(launcher.hidden).toBe(true);

    await vi.waitFor(() => {
      expect(fetchMock).toHaveBeenCalled();
    });
    const [, init] = fetchMock.mock.calls[0] as [string, RequestInit];
    expect((init.body as FormData).get('action')).toBe('zippio_zia_after_setup_intro_played');
    expect(window.localStorage.getItem('zippio_zia_after_setup_intro_v1')).toBe('1');

    needHelp.click();
    expect(panel.hidden).toBe(false);

    document.querySelector<HTMLButtonElement>('.zippio-zia-panel__close')!.click();
    expect(panel.hidden).toBe(true);
    expect(needHelp.hidden).toBe(false);
    expect(launcher.hidden).toBe(true);

    await vi.waitFor(() => {
      expect(
        fetchMock.mock.calls.some(([, init]) => {
          return (
            init.body instanceof FormData &&
            (init.body as FormData).get('action') === 'zippio_zia_waitlist_offer_closed'
          );
        }),
      ).toBe(true);
    });
    expect(document.querySelector<HTMLButtonElement>('.zippio-zia-actions__register')!.hidden).toBe(true);

    document.body.innerHTML = '';
    mountZiaWidget({ ...baseConfig, shellMode: 'after_setup', afterSetupIntroPlayed: true });
    expect(document.querySelectorAll('.zippio-zia-message--assistant').length).toBe(0);

    document.querySelector<HTMLButtonElement>('.zippio-zia-need-help')!.click();
    expect(document.querySelector<HTMLElement>('.zippio-zia-panel')!.hidden).toBe(false);
    expect(document.querySelectorAll('.zippio-zia-message--assistant').length).toBe(0);
    expect(document.querySelector<HTMLButtonElement>('.zippio-zia-launcher')!.hidden).toBe(true);
  });

  it('does not replay after-setup intro when localStorage says it played but server flag is still false', async () => {
    window.localStorage.setItem('zippio_zia_after_setup_intro_v1', '1');

    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({ success: true, data: { played: true } }),
    });
    vi.stubGlobal('fetch', fetchMock);

    mountZiaWidget({ ...baseConfig, shellMode: 'after_setup', afterSetupIntroPlayed: false });

    expect(document.querySelectorAll('.zippio-zia-message--assistant').length).toBe(0);
    expect(document.querySelector<HTMLButtonElement>('.zippio-zia-actions__register')!.hidden).toBe(false);

    await vi.waitFor(() => {
      expect(fetchMock).toHaveBeenCalled();
    });
    const [, init] = fetchMock.mock.calls[0] as [string, RequestInit];
    expect((init.body as FormData).get('action')).toBe('zippio_zia_after_setup_intro_played');
  });

  it('does not replay after-setup intro on remount when mark-played AJAX failed on the first visit', async () => {
    try {
      vi.useFakeTimers();
      window.localStorage.removeItem('zippio_zia_after_setup_intro_v1');

      const fetchMock = vi.fn().mockResolvedValue({
        ok: false,
        json: async () => ({ success: false }),
      });
      vi.stubGlobal('fetch', fetchMock);

      mountZiaWidget({ ...baseConfig, shellMode: 'after_setup', afterSetupIntroPlayed: false });

      await vi.waitFor(() => {
        expect(document.querySelectorAll('.zippio-zia-message--assistant').length).toBe(2);
      });
      expect(window.localStorage.getItem('zippio_zia_after_setup_intro_v1')).toBe('1');

      await vi.runAllTimersAsync();
      expect(fetchMock.mock.calls.length).toBe(3);

      document.body.innerHTML = '';
      fetchMock.mockClear();

      mountZiaWidget({ ...baseConfig, shellMode: 'after_setup', afterSetupIntroPlayed: false });

      expect(document.querySelectorAll('.zippio-zia-message--assistant').length).toBe(0);
      expect(document.querySelector<HTMLButtonElement>('.zippio-zia-actions__register')!.hidden).toBe(false);

      await vi.runAllTimersAsync();
      expect(fetchMock.mock.calls.length).toBe(3);
      expect((fetchMock.mock.calls[0]?.[1] as RequestInit).body).toBeInstanceOf(FormData);
      expect(((fetchMock.mock.calls[0]?.[1] as RequestInit).body as FormData).get('action')).toBe(
        'zippio_zia_after_setup_intro_played',
      );
    } finally {
      vi.useRealTimers();
    }
  });

  it('shows one canned instruction on first plugin setup open of an empty chat', () => {
    const firstOpenLine = 'You are on the Welcome step — tell me if anything is unclear.';
    mountZiaWidget({ ...baseConfig, firstOpenLine });
    document.querySelector<HTMLButtonElement>('.zippio-zia-launcher')!.click();

    const bodies = [...document.querySelectorAll('.zippio-zia-message--assistant .zippio-zia-message__body')].map(
      (node) => node.textContent,
    );
    expect(bodies).toEqual([firstOpenLine]);
  });

  it('does not duplicate the canned first-open line in the same page session', () => {
    mountZiaWidget({ ...baseConfig, firstOpenLine: 'Step one: say hello.' });
    const launcher = document.querySelector<HTMLButtonElement>('.zippio-zia-launcher')!;
    launcher.click();
    document.querySelector<HTMLButtonElement>('.zippio-zia-panel__close')!.click();
    launcher.click();

    expect(document.querySelectorAll('.zippio-zia-message--assistant').length).toBe(1);
  });

  it('keeps earlier website Yes/No visible when a later reply adds another quote offer', async () => {
    const fetchMock = vi
      .fn()
      .mockResolvedValueOnce({
        ok: true,
        json: async () => ({
          reply: 'Want a quote on your first site?',
          handoff: 'website_quote',
        }),
      })
      .mockResolvedValueOnce({
        ok: true,
        json: async () => ({
          reply: 'Want a quote on your second idea?',
          handoff: 'website_quote',
        }),
      });
    vi.stubGlobal('fetch', fetchMock);

    const root = mountZiaWidget(websiteConfig({ visitorId: 'visitor-2', firstOpenLine: '' }));
    openZiaWidgetPanel(root);

    document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!.value = 'First site';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      expect(countVisibleInTranscript('.zippio-zia-actions__website-quote')).toBe(1);
    });

    document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!.value = 'Second site';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      expect(fetchMock.mock.calls.length).toBe(2);
      expect(countVisibleInTranscript('.zippio-zia-actions__website-quote')).toBe(2);
    });
    expect(countVisibleInTranscript('.zippio-zia-actions__quote-no')).toBe(2);
  });

  it('keeps website Yes/No visible after a follow-up reply with handoff null', async () => {
    const fetchMock = vi
      .fn()
      .mockResolvedValueOnce({
        ok: true,
        json: async () => ({
          reply: 'Want a quote?',
          handoff: 'website_quote',
        }),
      })
      .mockResolvedValueOnce({
        ok: true,
        json: async () => ({
          reply: 'Happy to help with anything else.',
          handoff: null,
        }),
      });
    vi.stubGlobal('fetch', fetchMock);

    const root = mountZiaWidget(websiteConfig({ firstOpenLine: '' }));
    openZiaWidgetPanel(root);

    document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!.value = 'I need a site';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      expect(document.querySelector<HTMLButtonElement>('.zippio-zia-actions__quote-no')!.hidden).toBe(false);
    });

    document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!.value = 'Tell me more';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      expect(fetchMock.mock.calls.length).toBe(2);
    });

    expect(document.querySelector<HTMLButtonElement>('.zippio-zia-actions__quote')!.hidden).toBe(false);
    expect(document.querySelector<HTMLButtonElement>('.zippio-zia-actions__quote-no')!.hidden).toBe(false);
  });

  it('hides website Yes/No after No and on later website_quote handoffs for the same visitor', async () => {
    window.localStorage.removeItem(websiteQuoteClosedStorageKey('visitor-1'));

    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({
        reply: 'Want a quote?',
        handoff: 'website_quote',
      }),
    });
    vi.stubGlobal('fetch', fetchMock);

    const root = mountZiaWidget(websiteConfig({ firstOpenLine: '' }));
    openZiaWidgetPanel(root);

    document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!.value = 'I need a site';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      expect(document.querySelector<HTMLButtonElement>('.zippio-zia-actions__quote-no')!.hidden).toBe(false);
    });

    document.querySelector<HTMLButtonElement>('.zippio-zia-actions__quote-no')!.click();

    expect(window.localStorage.getItem(websiteQuoteClosedStorageKey('visitor-1'))).toBe('1');
    expect(queryVisibleInTranscript('.zippio-zia-actions__quote-no')).toBeNull();

    fetchMock.mockResolvedValueOnce({
      ok: true,
      json: async () => ({ reply: 'Another quote?', handoff: 'website_quote' }),
    });

    document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!.value = 'Again?';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      expect(fetchMock.mock.calls.length).toBeGreaterThanOrEqual(2);
    });

    expect(queryVisibleInTranscript('.zippio-zia-actions__quote')).toBeNull();
    expect(queryVisibleInTranscript('.zippio-zia-actions__quote-no')).toBeNull();
  });

  it('appends install-offer transcript and history when website quote No is clicked', async () => {
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({
        reply: 'Would you like a website quote?',
        handoff: 'website_quote',
      }),
    });
    vi.stubGlobal('fetch', fetchMock);

    const root = mountZiaWidget(websiteConfig({ firstOpenLine: '' }));
    openZiaWidgetPanel(root);

    document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!.value = 'I need a site';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      expect(document.querySelector<HTMLButtonElement>('.zippio-zia-actions__quote-no')!.hidden).toBe(false);
    });

    const callsBeforeNo = fetchMock.mock.calls.length;
    queryVisibleInTranscript<HTMLButtonElement>('.zippio-zia-actions__quote-no')!.click();

    expect(fetchMock.mock.calls.length).toBe(callsBeforeNo);
    expect(queryVisibleInTranscript('.zippio-zia-actions__quote-no')).toBeNull();
    expect(queryVisibleInTranscript('.zippio-zia-actions__quote')).toBeNull();

    const bodies = [...document.querySelectorAll('.zippio-zia-message__body')].map((node) => node.textContent);
    expect(bodies).toContain('No');
    expect(bodies).toContain(baseConfig.labels.websiteQuoteNoTuneUp);

    const contactLink = queryVisibleInTranscript<HTMLAnchorElement>('.zippio-zia-actions__contact')!;
    expect(contactLink.href).toBe('https://zippio.com.au/contact/');
    expect(queryVisibleInTranscript<HTMLAnchorElement>('.zippio-zia-actions__install')!.href).toBe(
      'https://checkout.example.com/install',
    );

    fetchMock.mockResolvedValueOnce({
      ok: true,
      json: async () => ({ reply: 'Sure thing.', handoff: null }),
    });

    document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!.value = 'Thanks';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      expect(fetchMock.mock.calls.length).toBe(callsBeforeNo + 1);
    });

    const [, init] = fetchMock.mock.calls[fetchMock.mock.calls.length - 1] as [string, RequestInit];
    expect(init.body).toBeInstanceOf(FormData);
    const formData = init.body as FormData;
    const history = JSON.parse(String(formData.get('history'))) as Array<{ role: string; content: string }>;
    expect(history).toEqual(
      expect.arrayContaining([
        { role: 'user', content: 'No' },
        { role: 'assistant', content: baseConfig.labels.websiteQuoteNoTuneUp },
      ]),
    );
  });

  it('uses install-offer copy without Install button when install URL is missing', async () => {
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({
        reply: 'Would you like a website quote?',
        handoff: 'website_quote',
      }),
    });
    vi.stubGlobal('fetch', fetchMock);

    const root = mountZiaWidget(
      websiteConfig({ installUrl: '', contactUrl: 'https://zippio.com.au/contact/', firstOpenLine: '' }),
    );
    openZiaWidgetPanel(root);

    document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!.value = 'I need a site';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      expect(document.querySelector<HTMLButtonElement>('.zippio-zia-actions__quote-no')!.hidden).toBe(false);
    });

    document.querySelector<HTMLButtonElement>('.zippio-zia-actions__quote-no')!.click();

    const bodies = [...document.querySelectorAll('.zippio-zia-message__body')].map((node) => node.textContent);
    expect(bodies).toContain(baseConfig.labels.websiteQuoteNoTuneUpWithoutInstall);
    expect(queryVisibleInTranscript('.zippio-zia-actions__install')).toBeNull();
    expect(queryVisibleInTranscript<HTMLAnchorElement>('.zippio-zia-actions__contact')!.href).toBe(
      'https://zippio.com.au/contact/',
    );
  });

  it('opens the website panel when a site-check trigger is clicked', () => {
    const firstOpenLine = 'What WordPress version is your site on? Check Dashboard → At a Glance.';
    const config = websiteConfig({ installUrl: '', firstOpenLine });

    const root = mountZiaWidget(config);
    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'zippio-zia-site-check-trigger';
    trigger.setAttribute('data-zippio-zia-open', '');
    document.body.append(trigger);

    document.addEventListener('click', (event) => {
      if (!(event.target instanceof Element)) {
        return;
      }
      if (!event.target.closest('[data-zippio-zia-open], .zippio-zia-site-check-trigger')) {
        return;
      }
      event.preventDefault();
      openZiaWidgetPanel(root);
    });

    trigger.click();
    expect(document.querySelector<HTMLElement>('.zippio-zia-panel')!.hidden).toBe(false);
    expect(document.querySelector('.zippio-zia-message__body')?.textContent).toBe(firstOpenLine);
  });

  it('shows the website WordPress-version canned line on first open', () => {
    const firstOpenLine = 'What WordPress version is your site on? Check Dashboard → At a Glance.';
    const root = mountZiaWidget(websiteConfig({ installUrl: '', firstOpenLine }));
    openZiaWidgetPanel(root);

    expect(document.querySelector('.zippio-zia-message__body')?.textContent).toBe(firstOpenLine);
  });

  it('does not show a canned first-open line when the plugin is unlicensed', () => {
    mountZiaWidget({ ...baseConfig, licensed: false, firstOpenLine: 'This should not appear.' });
    document.querySelector<HTMLButtonElement>('.zippio-zia-launcher')!.click();

    expect(document.querySelectorAll('.zippio-zia-message--assistant').length).toBe(0);
  });

  it('blocks send when the site is not licensed', async () => {
    const fetchMock = vi.fn();
    vi.stubGlobal('fetch', fetchMock);

    mountZiaWidget({ ...baseConfig, licensed: false });
    document.querySelector<HTMLButtonElement>('.zippio-zia-launcher')!.click();

    const input = document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!;
    expect(input.disabled).toBe(true);
    input.value = 'Hello';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await new Promise((resolve) => {
      setTimeout(resolve, 0);
    });

    const chatCalls = fetchMock.mock.calls.filter(([, init]) => {
      if (!(init.body instanceof FormData)) {
        return false;
      }

      return (init.body as FormData).get('action') === 'zippio_zia_chat';
    });
    expect(chatCalls).toHaveLength(0);
  });

  it('hides register interest during canned intro when waitlistOfferClosed is true', async () => {
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({ success: true, data: { played: true } }),
    });
    vi.stubGlobal('fetch', fetchMock);

    mountZiaWidget({
      ...baseConfig,
      shellMode: 'after_setup',
      afterSetupIntroPlayed: false,
      waitlistOfferClosed: true,
    });

    await vi.waitFor(() => {
      expect(document.querySelectorAll('.zippio-zia-message--assistant').length).toBe(2);
    });

    expect(document.querySelector<HTMLButtonElement>('.zippio-zia-actions__register')!.hidden).toBe(true);
  });

  it('closes the waitlist offer when Cancel is clicked and ignores later waitlist handoffs', async () => {
    const fetchMock = vi
      .fn()
      .mockResolvedValueOnce({
        ok: true,
        json: async () => ({ success: true, data: { closed: true } }),
      })
      .mockResolvedValueOnce({
        ok: true,
        json: async () => ({
          success: true,
          data: { reply: 'Ask again later.', handoff: 'waitlist' },
        }),
      });
    vi.stubGlobal('fetch', fetchMock);

    mountZiaWidget(afterSetupPluginConfig());
    document.querySelector<HTMLButtonElement>('.zippio-zia-need-help')!.click();

    document.querySelector<HTMLButtonElement>('.zippio-zia-actions__register')!.click();
    document.querySelector<HTMLButtonElement>('.zippio-zia-waitlist__cancel')!.click();

    await vi.waitFor(() => {
      expect(document.querySelector<HTMLButtonElement>('.zippio-zia-actions__register')!.hidden).toBe(true);
    });

    document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!.value = 'Again?';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      expect(fetchMock.mock.calls.length).toBeGreaterThanOrEqual(2);
    });
    expect(document.querySelector<HTMLButtonElement>('.zippio-zia-actions__register')!.hidden).toBe(true);
  });

  it('keeps register interest when waitlist submit fails', async () => {
    const fetchMock = vi.fn().mockResolvedValueOnce({
      ok: true,
      json: async () => ({ success: false, data: { message: 'Failed' } }),
    });
    vi.stubGlobal('fetch', fetchMock);

    mountZiaWidget(afterSetupPluginConfig());
    document.querySelector<HTMLButtonElement>('.zippio-zia-need-help')!.click();

    document.querySelector<HTMLButtonElement>('.zippio-zia-actions__register')!.click();
    document.querySelector<HTMLInputElement>('.zippio-zia-waitlist__name')!.value = 'Alex';
    document.querySelector<HTMLInputElement>('.zippio-zia-waitlist__business')!.value = 'Acme';
    document.querySelector<HTMLInputElement>('.zippio-zia-waitlist__email')!.value = 'alex@example.com';
    document.querySelector<HTMLInputElement>('.zippio-zia-waitlist__phone')!.value = '0400000000';
    document.querySelector<HTMLInputElement>('.zippio-zia-waitlist__website')!.value = 'https://example.com';
    document.querySelector<HTMLButtonElement>('.zippio-zia-waitlist__submit')!.click();

    await vi.waitFor(() => {
      expect(fetchMock.mock.calls.length).toBeGreaterThanOrEqual(1);
    });

    await vi.waitFor(() => {
      expect(document.querySelector('.zippio-zia-transcript')!.textContent).toContain('Failed');
    });

    const closeCall = fetchMock.mock.calls.find(([, init]) => {
      return (
        init.body instanceof FormData &&
        (init.body as FormData).get('action') === 'zippio_zia_waitlist_offer_closed'
      );
    });
    expect(closeCall).toBeUndefined();
    expect(document.querySelector<HTMLButtonElement>('.zippio-zia-actions__register')!.hidden).toBe(false);
  });

  it('submits waitlist with https added when the visitor omits the scheme', async () => {
    const fetchMock = vi
      .fn()
      .mockResolvedValueOnce({
        ok: true,
        json: async () => ({
          success: true,
          data: { message: 'Thanks — we will be in touch.' },
        }),
      })
      .mockResolvedValueOnce({
        ok: true,
        json: async () => ({ success: true, data: { closed: true } }),
      });
    vi.stubGlobal('fetch', fetchMock);

    mountZiaWidget(afterSetupPluginConfig());
    document.querySelector<HTMLButtonElement>('.zippio-zia-need-help')!.click();

    document.querySelector<HTMLButtonElement>('.zippio-zia-actions__register')!.click();
    document.querySelector<HTMLInputElement>('.zippio-zia-waitlist__name')!.value = 'Alex';
    document.querySelector<HTMLInputElement>('.zippio-zia-waitlist__business')!.value = 'Acme';
    document.querySelector<HTMLInputElement>('.zippio-zia-waitlist__email')!.value = 'alex@example.com';
    document.querySelector<HTMLInputElement>('.zippio-zia-waitlist__phone')!.value = '0400000000';
    document.querySelector<HTMLInputElement>('.zippio-zia-waitlist__website')!.value = 'mysite.com.au';
    expect(document.querySelector<HTMLInputElement>('.zippio-zia-waitlist__website')!.type).toBe('text');
    document.querySelector<HTMLButtonElement>('.zippio-zia-waitlist__submit')!.click();

    await vi.waitFor(() => {
      expect(fetchMock.mock.calls.length).toBeGreaterThanOrEqual(1);
    });

    const waitlistCall = fetchMock.mock.calls.find(([, init]) => {
      return init.body instanceof FormData && (init.body as FormData).get('action') === 'zippio_zia_waitlist';
    });
    expect(waitlistCall).toBeDefined();
    const [, waitlistInit] = waitlistCall as [string, RequestInit];
    expect((waitlistInit.body as FormData).get('website')).toBe('https://mysite.com.au');
  });

  it('submits website quote with https added when the visitor omits the scheme', async () => {
    const fetchMock = vi
      .fn()
      .mockResolvedValueOnce({
        ok: true,
        json: async () => ({
          reply: 'Want a quote?',
          handoff: 'website_quote',
        }),
      })
      .mockResolvedValueOnce({
        ok: true,
        json: async () => ({ message: 'Thanks — we will email you a quote.' }),
      });
    vi.stubGlobal('fetch', fetchMock);

    const root = mountZiaWidget(websiteConfig({ firstOpenLine: '' }));
    openZiaWidgetPanel(root);

    document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!.value = 'I need a site';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      expect(document.querySelector<HTMLButtonElement>('.zippio-zia-actions__quote')!.hidden).toBe(false);
    });

    document.querySelector<HTMLButtonElement>('.zippio-zia-actions__quote')!.click();
    document.querySelector<HTMLInputElement>('.zippio-zia-quote__name')!.value = 'Alex';
    document.querySelector<HTMLInputElement>('.zippio-zia-quote__business')!.value = 'Acme';
    document.querySelector<HTMLInputElement>('.zippio-zia-quote__email')!.value = 'alex@example.com';
    document.querySelector<HTMLInputElement>('.zippio-zia-quote__phone')!.value = '0400000000';
    document.querySelector<HTMLInputElement>('.zippio-zia-quote__website')!.value = 'mysite.com.au';
    expect(document.querySelector<HTMLInputElement>('.zippio-zia-quote__website')!.type).toBe('text');
    document.querySelector<HTMLButtonElement>('.zippio-zia-quote__submit')!.click();

    await vi.waitFor(() => {
      expect(fetchMock.mock.calls.length).toBeGreaterThanOrEqual(2);
    });

    const quoteCall = fetchMock.mock.calls.find(([url]) => String(url).includes('/website-quote'));
    expect(quoteCall).toBeDefined();
    const quoteBody = JSON.parse(String((quoteCall![1] as RequestInit).body));
    expect(quoteBody.website).toBe('https://mysite.com.au');
  });

  it('hides website Yes/No after successful quote submit and later website_quote handoffs', async () => {
    window.localStorage.removeItem(websiteQuoteClosedStorageKey('visitor-1'));

    const fetchMock = vi
      .fn()
      .mockResolvedValueOnce({
        ok: true,
        json: async () => ({
          reply: 'Want a quote?',
          handoff: 'website_quote',
        }),
      })
      .mockResolvedValueOnce({
        ok: true,
        json: async () => ({ message: 'Thanks — we will email you a quote.' }),
      })
      .mockResolvedValueOnce({
        ok: true,
        json: async () => ({
          reply: 'Another quote?',
          handoff: 'website_quote',
        }),
      });
    vi.stubGlobal('fetch', fetchMock);

    const root = mountZiaWidget(websiteConfig({ firstOpenLine: '' }));
    openZiaWidgetPanel(root);

    document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!.value = 'I need a site';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      expect(document.querySelector<HTMLButtonElement>('.zippio-zia-actions__quote')!.hidden).toBe(false);
    });

    document.querySelector<HTMLButtonElement>('.zippio-zia-actions__quote')!.click();
    document.querySelector<HTMLInputElement>('.zippio-zia-quote__name')!.value = 'Alex';
    document.querySelector<HTMLInputElement>('.zippio-zia-quote__business')!.value = 'Acme';
    document.querySelector<HTMLInputElement>('.zippio-zia-quote__email')!.value = 'alex@example.com';
    document.querySelector<HTMLInputElement>('.zippio-zia-quote__phone')!.value = '0400000000';
    document.querySelector<HTMLInputElement>('.zippio-zia-quote__website')!.value = 'https://example.com';
    document.querySelector<HTMLButtonElement>('.zippio-zia-quote__submit')!.click();

    await vi.waitFor(() => {
      expect(window.localStorage.getItem(websiteQuoteClosedStorageKey('visitor-1'))).toBe('1');
    });

    document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!.value = 'Again?';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      expect(fetchMock.mock.calls.length).toBeGreaterThanOrEqual(3);
    });

    expect(queryVisibleInTranscript('.zippio-zia-actions__quote')).toBeNull();
    expect(queryVisibleInTranscript('.zippio-zia-actions__quote-no')).toBeNull();
  });

  it('keeps website Yes/No after quote Cancel for the same open offer', async () => {
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({
        reply: 'Want a quote?',
        handoff: 'website_quote',
      }),
    });
    vi.stubGlobal('fetch', fetchMock);

    const root = mountZiaWidget(websiteConfig({ firstOpenLine: '' }));
    openZiaWidgetPanel(root);

    document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!.value = 'I need a site';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      expect(document.querySelector<HTMLButtonElement>('.zippio-zia-actions__quote')!.hidden).toBe(false);
    });

    document.querySelector<HTMLButtonElement>('.zippio-zia-actions__quote')!.click();
    expect(queryVisibleInTranscript('.zippio-zia-actions__website-quote')).toBeNull();
    expect(queryVisibleInTranscript('.zippio-zia-quote')).not.toBeNull();

    document.querySelector<HTMLButtonElement>('.zippio-zia-quote__cancel')!.click();

    expect(queryVisibleInTranscript('.zippio-zia-actions__quote')).not.toBeNull();
    expect(queryVisibleInTranscript('.zippio-zia-actions__quote-no')).not.toBeNull();
    expect(queryVisibleInTranscript('.zippio-zia-quote')).toBeNull();
  });

  it('shows website Yes/No for a second visitor after the first visitor closed the offer', async () => {
    window.localStorage.setItem(websiteQuoteClosedStorageKey('visitor-1'), '1');

    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({
        reply: 'Want a quote?',
        handoff: 'website_quote',
      }),
    });
    vi.stubGlobal('fetch', fetchMock);

    const root = mountZiaWidget(websiteConfig({ visitorId: 'visitor-2', firstOpenLine: '' }));
    openZiaWidgetPanel(root);

    document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!.value = 'I need a site';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      expect(document.querySelector<HTMLButtonElement>('.zippio-zia-actions__quote-no')!.hidden).toBe(false);
    });
  });

  it('hides website quote actions on plugin after setup when handoff is website_quote', async () => {
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({
        success: true,
        data: { reply: 'Quote?', handoff: 'website_quote' },
      }),
    });
    vi.stubGlobal('fetch', fetchMock);

    mountZiaWidget(afterSetupPluginConfig());
    document.querySelector<HTMLButtonElement>('.zippio-zia-need-help')!.click();

    document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!.value = 'Site quote?';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      expect(fetchMock).toHaveBeenCalled();
    });

    expect(document.querySelector<HTMLButtonElement>('.zippio-zia-actions__quote')!.hidden).toBe(true);
    expect(document.querySelector<HTMLButtonElement>('.zippio-zia-actions__quote-no')!.hidden).toBe(true);
  });

  it('keeps the website panel open after a chat message is sent', async () => {
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({
        reply: 'Here is help.',
        handoff: null,
      }),
    });
    vi.stubGlobal('fetch', fetchMock);

    const root = mountZiaWidget(websiteConfig({ firstOpenLine: '' }));
    openZiaWidgetPanel(root);

    document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!.value = 'Hello';
    document.querySelector<HTMLButtonElement>('.zippio-zia-composer__send')!.click();

    await vi.waitFor(() => {
      expect(fetchMock).toHaveBeenCalled();
    });

    expect(document.querySelector<HTMLElement>('.zippio-zia-panel')!.hidden).toBe(false);
  });

  it('mounts website boot failure UI with a generic message and no diagnostic for visitors', () => {
    mountWebsiteWidgetBootFailure({
      launcherLabel: 'Chat with Zia',
      message: 'Something went wrong. Try again.',
      photoUrl: 'https://example.com/zia.webp',
    });

    expect(document.querySelector('.zippio-zia-root--boot-failure')).not.toBeNull();
    expect(document.querySelector('.zippio-zia-boot-failure__message')!.textContent).toBe(
      'Something went wrong. Try again.',
    );
    expect(document.querySelector('.zippio-zia-boot-failure__diagnostic')).toBeNull();

    document.querySelector<HTMLButtonElement>('.zippio-zia-launcher')!.click();
    expect(document.querySelector<HTMLElement>('.zippio-zia-panel')!.hidden).toBe(false);
  });

  it('includes admin diagnostic text in the boot failure panel when provided', () => {
    const root = mountWebsiteWidgetBootFailure({
      launcherLabel: 'Chat with Zia',
      message: 'Something went wrong. Try again.',
      photoUrl: 'https://example.com/zia.webp',
      diagnostic: 'Proxy: https://proxy.example.com/zia\nConfig request failed',
    });

    openZiaWidgetPanel(root);
    expect(document.querySelector('.zippio-zia-boot-failure__diagnostic')!.textContent).toContain(
      'Config request failed',
    );
  });

  it('formatWebsiteBootDiagnostic includes proxy base and error message', () => {
    const text = formatWebsiteBootDiagnostic(
      new Error('Config request failed'),
      'https://proxy.example.com/zia',
    );
    expect(text).toContain('https://proxy.example.com/zia');
    expect(text).toContain('Config request failed');
  });

  it('mounts boot failure shell when website widget config fetch fails', async () => {
    document.body.innerHTML = '<button type="button" class="zippio-zia-site-check-trigger">Check</button>';
    window.zippioZia = {
      mode: 'website',
      proxyBaseUrl: 'https://proxy.example.com/api/external/proxy/zia',
      photoUrl: 'https://example.com/zia.webp',
      bootDiagnostics: true,
      labels: {
        launcher: 'Will Zippio work on my website?',
        errorGeneric: 'Something went wrong. Try again.',
      },
    };

    const warn = vi.spyOn(console, 'warn').mockImplementation(() => {});
    const fetchMock = vi.fn().mockResolvedValue({
      ok: false,
      status: 503,
      json: async () => ({ message: 'unavailable' }),
    });
    vi.stubGlobal('fetch', fetchMock);

    vi.resetModules();
    await import('../../common/zia-widget/src/main');

    await vi.waitFor(() => {
      expect(document.querySelector('.zippio-zia-root--boot-failure')).not.toBeNull();
    });

    document.querySelector<HTMLButtonElement>('.zippio-zia-site-check-trigger')!.click();
    expect(document.querySelector<HTMLElement>('.zippio-zia-panel')!.hidden).toBe(false);
    expect(document.querySelector('.zippio-zia-boot-failure__diagnostic')!.textContent).toContain(
      'proxy.example.com',
    );
    expect(warn).toHaveBeenCalled();
    warn.mockRestore();
  });

  it('boots plugin widget when PHP localized licensed is the string "1"', async () => {
    window.zippioZia = {
      ajaxUrl: '/wp-admin/admin-ajax.php',
      ajaxAction: 'zippio_zia_chat',
      nonce: 'test-nonce',
      licensed: '1' as unknown as boolean,
      labels: baseConfig.labels,
    };

    vi.resetModules();
    await import('../../common/zia-widget/src/main');

    document.querySelector<HTMLButtonElement>('.zippio-zia-launcher')!.click();
    const input = document.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input')!;
    expect(input.disabled).toBe(false);
    expect(document.querySelector('.zippio-zia-license-notice')!.hidden).toBe(true);
  });
});