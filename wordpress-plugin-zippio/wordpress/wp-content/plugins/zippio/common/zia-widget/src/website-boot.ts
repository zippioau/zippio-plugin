import { normalizeChatReply } from './chat-reply';
import { errorFromJsonResponse, isJsonRecord, readResponseJson } from './fetch-json';
import { normalizeHandoff } from './handoff';
import { DEFAULT_SUPPORT_EMAIL, formatSupportLabel } from './support-label';
import { historyTurnsForChatRequest } from './widget-utils';
import {
  applyZiaPricePlaceholders,
  parseZiaPriceTokens,
  type ZiaPriceTokens,
} from './price-placeholders';
import type { ZiaChatTurn, ZiaWebsiteConfig, ZiaWidgetLabels, ZiaPluginMessageResult } from './types';

const VISITOR_STORAGE_KEY = 'zippio_zia_visitor_id';
const VISITOR_TOKEN_STORAGE_KEY = 'zippio_zia_visitor_token';
const WEBSITE_QUOTE_CLOSED_KEY_PREFIX = 'zippio_zia_website_quote_closed_v1:';

export function websiteQuoteClosedStorageKey(visitorId: string): string {
  return `${WEBSITE_QUOTE_CLOSED_KEY_PREFIX}${visitorId}`;
}

export function isWebsiteQuoteOfferClosed(visitorId: string): boolean {
  if (visitorId === '') {
    return false;
  }

  try {
    return window.localStorage.getItem(websiteQuoteClosedStorageKey(visitorId)) === '1';
  } catch (storageError) {
    if (isDomStorageError(storageError)) {
      return false;
    }
    return false;
  }
}

export function markWebsiteQuoteOfferClosed(visitorId: string): void {
  if (visitorId === '') {
    return;
  }

  try {
    window.localStorage.setItem(websiteQuoteClosedStorageKey(visitorId), '1');
  } catch (storageError) {
    if (isDomStorageError(storageError)) {
      return;
    }
  }
}

function isDomStorageError(error: unknown): error is DOMException {
  return error instanceof DOMException;
}

export const defaultWebsiteLabels: ZiaWidgetLabels = {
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
  licenseRequired: '',
  sending: 'Sending…',
  assistantTyping: 'Zia is typing',
  errorGeneric: 'Something went wrong. Try again.',
  needHelp: 'Need help?',
  registerInterest: 'Yes, let me know when it launches',
  waitlistName: 'Your name',
  waitlistBusiness: 'Business name',
  waitlistEmail: 'Email',
  waitlistPhone: 'Phone',
  waitlistWebsite: 'Website',
  waitlistSubmit: 'Send my details',
  waitlistCancel: 'Cancel',
  websiteQuotePrompt: 'Interested in a new website? From {{price_website_quote_from}}.',
  websiteQuoteYes: 'Yes',
  websiteQuoteNo: 'No',
  quoteCurrentWebsite: 'Current website address',
  quoteSubmit: 'Request quote',
  quoteCancel: 'Cancel',
  websiteQuoteNoTuneUp:
    'No worries. WordPress Tune-up is {{price_wordpress_tune_up}} and Professional Install is {{price_professional_install}}, GST included each. Tap the Install button in this chat to book, or Contact us if you prefer.',
  websiteQuoteNoTuneUpWithoutInstall:
    'No worries. WordPress Tune-up is {{price_wordpress_tune_up}} and Professional Install is {{price_professional_install}}, GST included each. Tap Contact us in this chat if you would like our team to help.',
};

type WebsitePublicConfig = {
  visitor_id: string;
  visitor_token: string;
  support_url: string;
  install_url: string;
  contact_url: string;
  websites_seo_url: string;
  prices: ZiaPriceTokens;
};

export function getOrCreateVisitorId(): string {
  try {
    const existing = window.localStorage.getItem(VISITOR_STORAGE_KEY);
    if (existing && existing.length > 0) {
      return existing;
    }

    const created = crypto.randomUUID();
    window.localStorage.setItem(VISITOR_STORAGE_KEY, created);
    return created;
  } catch (storageError) {
    if (storageError instanceof DOMException) {
      return crypto.randomUUID();
    }
    return crypto.randomUUID();
  }
}

export async function fetchWebsitePublicConfig(proxyBaseUrl: string): Promise<WebsitePublicConfig> {
  const visitorHint = getOrCreateVisitorId();
  let visitorTokenHint = '';
  try {
    visitorTokenHint = window.localStorage.getItem(VISITOR_TOKEN_STORAGE_KEY) ?? '';
  } catch (storageReadError) {
    if (!isDomStorageError(storageReadError)) {
      throw storageReadError;
    }
  }

  const configUrl = new URL(`${proxyBaseUrl.replace(/\/$/, '')}/website-config`);
  configUrl.searchParams.set('visitor_id', visitorHint);
  if (visitorTokenHint !== '') {
    configUrl.searchParams.set('visitor_token', visitorTokenHint);
  }
  const response = await fetch(configUrl.toString(), {
    method: 'GET',
    headers: { Accept: 'application/json' },
  });

  const payload = await readResponseJson(response, defaultWebsiteLabels.errorGeneric);

  if (!response.ok) {
    throw errorFromJsonResponse(response, payload, defaultWebsiteLabels.errorGeneric);
  }

  if (!isJsonRecord(payload)) {
    throw new Error(defaultWebsiteLabels.errorGeneric);
  }
  const visitorId =
    typeof payload.visitor_id === 'string' && payload.visitor_id !== '' ? payload.visitor_id : visitorHint;
  const visitorToken = typeof payload.visitor_token === 'string' ? payload.visitor_token : '';

  try {
    window.localStorage.setItem(VISITOR_STORAGE_KEY, visitorId);
    if (visitorToken !== '') {
      window.localStorage.setItem(VISITOR_TOKEN_STORAGE_KEY, visitorToken);
    }
  } catch (storageWriteError) {
    if (!isDomStorageError(storageWriteError)) {
      throw storageWriteError;
    }
  }

  return {
    visitor_id: visitorId,
    visitor_token: visitorToken,
    support_url:
      typeof payload.support_url === 'string' ? payload.support_url : `mailto:${DEFAULT_SUPPORT_EMAIL}`,
    install_url: typeof payload.install_url === 'string' ? payload.install_url : '',
    contact_url: typeof payload.contact_url === 'string' ? payload.contact_url : '',
    websites_seo_url:
      typeof payload.websites_seo_url === 'string' ? payload.websites_seo_url : '',
    prices: parseZiaPriceTokens(payload.prices),
  };
}

function applyPricesToLabels(labels: ZiaWidgetLabels, prices: ZiaPriceTokens): ZiaWidgetLabels {
  const next = { ...labels };
  (Object.keys(next) as (keyof ZiaWidgetLabels)[]).forEach((key) => {
    const value = next[key];
    if (typeof value === 'string') {
      next[key] = applyZiaPricePlaceholders(value, prices);
    }
  });

  return next;
}

export async function buildWebsiteWidgetConfig(
  proxyBaseUrl: string,
  photoUrl: string,
  partialLabels: Partial<ZiaWidgetLabels> = {},
): Promise<ZiaWebsiteConfig> {
  const remote = await fetchWebsitePublicConfig(proxyBaseUrl);

  const mergedLabels = applyPricesToLabels(
    { ...defaultWebsiteLabels, ...partialLabels },
    remote.prices,
  );

  return {
    mode: 'website',
    photoUrl,
    proxyBaseUrl: proxyBaseUrl.replace(/\/$/, ''),
    visitorId: remote.visitor_id,
    visitorToken: remote.visitor_token,
    licensed: true,
    firstOpenLine: '',
    installUrl: remote.install_url,
    contactUrl: remote.contact_url,
    websitesSeoUrl: remote.websites_seo_url,
    supportUrl: remote.support_url,
    labels: {
      ...mergedLabels,
      support: formatSupportLabel(mergedLabels.support, remote.support_url),
    },
  };
}

export async function sendWebsiteMessage(
  config: ZiaWebsiteConfig,
  message: string,
  history: ZiaChatTurn[],
  screenshots: File[] = [],
): Promise<ZiaPluginMessageResult> {
  const url = `${config.proxyBaseUrl}/website-chat`;
  const body = new FormData();
  body.append('visitor_id', config.visitorId);
  body.append('visitor_token', config.visitorToken);
  body.append('message', message);
  body.append('history', JSON.stringify(historyTurnsForChatRequest(history)));
  if (screenshots.length === 1) {
    const file = screenshots[0];
    body.append('screenshot', file, file.name);
  } else if (screenshots.length > 1) {
    for (const file of screenshots) {
      body.append('screenshots[]', file, file.name);
    }
  }

  const response = await fetch(url, {
    method: 'POST',
    headers: {
      Accept: 'application/json',
    },
    body,
  });

  const responseBody = await readResponseJson(response, config.labels.errorGeneric);

  if (!response.ok) {
    throw errorFromJsonResponse(response, responseBody, config.labels.errorGeneric);
  }

  if (!isJsonRecord(responseBody)) {
    throw new Error(config.labels.errorGeneric);
  }

  const rawReply = typeof responseBody.reply === 'string' ? responseBody.reply : '';
  if (rawReply === '') {
    throw new Error(config.labels.errorGeneric);
  }

  const normalized = normalizeChatReply(rawReply, normalizeHandoff(responseBody.handoff));
  if (normalized.reply === '') {
    throw new Error(config.labels.errorGeneric);
  }

  return normalized;
}