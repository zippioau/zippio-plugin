import type { ZiaScreenshotPayload } from './screenshot';
import { DEFAULT_SUPPORT_EMAIL, formatSupportLabel } from './support-label';
import type { ZiaChatTurn, ZiaHandoff, ZiaWebsiteConfig, ZiaWidgetLabels, ZiaPluginMessageResult } from './types';

const allowedHandoffs = new Set<ZiaHandoff>(['waitlist', 'website_quote', 'install']);

function normalizeHandoff(value: unknown): ZiaHandoff | null {
  if (typeof value !== 'string') {
    return null;
  }

  return allowedHandoffs.has(value as ZiaHandoff) ? (value as ZiaHandoff) : null;
}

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
  screenshotInvalid: 'Use a JPEG, PNG, or WebP image up to 5 MB.',
  send: 'Send',
  install: 'Book and pay for an install',
  support: 'Email %s',
  licenseRequired: '',
  sending: 'Sending…',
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
  websiteQuoteYes: 'Yes, quote my website',
  websiteQuoteNo: 'No',
  quoteCurrentWebsite: 'Current website address',
  quoteSubmit: 'Request quote',
  quoteCancel: 'Cancel',
  websiteQuoteNoTuneUp:
    'No worries. Our team can run a tune-up from $275 — backup and updates, then install — when you are ready. Use Book and pay for an install in the footer below.',
  websiteQuoteNoTuneUpWithoutInstall:
    'No worries. Our team can run a tune-up from $275 — backup and updates, then install — when you are ready.',
};

type WebsitePublicConfig = {
  visitor_id: string;
  visitor_token: string;
  support_url: string;
  install_url: string;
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

  if (!response.ok) {
    throw new Error(defaultWebsiteLabels.errorGeneric);
  }

  const payload = (await response.json()) as Partial<WebsitePublicConfig>;
  const visitorId = typeof payload.visitor_id === 'string' && payload.visitor_id !== '' ? payload.visitor_id : visitorHint;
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
  };
}

export async function buildWebsiteWidgetConfig(
  proxyBaseUrl: string,
  photoUrl: string,
  partialLabels: Partial<ZiaWidgetLabels> = {},
): Promise<ZiaWebsiteConfig> {
  const remote = await fetchWebsitePublicConfig(proxyBaseUrl);

  const mergedLabels = { ...defaultWebsiteLabels, ...partialLabels };

  return {
    mode: 'website',
    photoUrl,
    proxyBaseUrl: proxyBaseUrl.replace(/\/$/, ''),
    visitorId: remote.visitor_id,
    visitorToken: remote.visitor_token,
    licensed: true,
    firstOpenLine: '',
    installUrl: remote.install_url,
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
  screenshots: ZiaScreenshotPayload[] = [],
): Promise<ZiaPluginMessageResult> {
  const url = `${config.proxyBaseUrl}/website-chat`;
  const requestBody: Record<string, unknown> = {
    visitor_id: config.visitorId,
    visitor_token: config.visitorToken,
    message,
    history,
  };
  if (screenshots.length === 1) {
    requestBody.screenshot = screenshots[0];
  } else if (screenshots.length > 1) {
    requestBody.screenshots = screenshots;
  }

  const response = await fetch(url, {
    method: 'POST',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
    },
    body: JSON.stringify(requestBody),
  });

  const responseBody = (await response.json()) as { reply?: string; handoff?: string | null; message?: string };

  if (!response.ok) {
    const text = typeof responseBody.message === 'string' ? responseBody.message : config.labels.errorGeneric;
    throw new Error(text);
  }

  const reply = typeof responseBody.reply === 'string' ? responseBody.reply : '';
  if (reply === '') {
    throw new Error(config.labels.errorGeneric);
  }

  return {
    reply,
    handoff: normalizeHandoff(responseBody.handoff ?? null),
  };
}