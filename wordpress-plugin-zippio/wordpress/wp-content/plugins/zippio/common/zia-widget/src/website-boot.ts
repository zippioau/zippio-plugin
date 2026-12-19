import type { ZiaScreenshotPayload } from './screenshot';
import type { ZiaChatTurn, ZiaWebsiteConfig, ZiaWidgetLabels } from './types';

const VISITOR_STORAGE_KEY = 'zippio_zia_visitor_id';

export const defaultWebsiteLabels: ZiaWidgetLabels = {
  launcher: 'Chat with Zia',
  aiLabel: 'Zia · AI',
  composerPlaceholder: 'Type your message…',
  attachScreenshot: 'Attach screenshot',
  screenshotAttached: 'Screenshot attached',
  screenshotInvalid: 'Use a JPEG, PNG, or WebP image up to 5 MB.',
  send: 'Send',
  install: 'Install',
  support: 'Support',
  licenseRequired: '',
  sending: 'Sending…',
  errorGeneric: 'Something went wrong. Try again.',
  needHelp: 'Need help?',
  registerInterest: 'Register interest',
  waitlistPermission: 'Yes, let me know when it launches',
  waitlistName: 'Your name',
  waitlistBusiness: 'Business name',
  waitlistEmail: 'Email',
  waitlistPhone: 'Phone',
  waitlistWebsite: 'Website',
  waitlistSubmit: 'Send my details',
  waitlistCancel: 'Cancel',
  websiteQuoteYes: 'Yes, quote my website',
  quoteCurrentWebsite: 'Current website address',
  quoteSubmit: 'Request quote',
  quoteCancel: 'Cancel',
};

type WebsitePublicConfig = {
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
  const url = `${proxyBaseUrl.replace(/\/$/, '')}/website-config`;
  const response = await fetch(url, {
    method: 'GET',
    headers: { Accept: 'application/json' },
  });

  if (!response.ok) {
    throw new Error(defaultWebsiteLabels.errorGeneric);
  }

  const payload = (await response.json()) as Partial<WebsitePublicConfig>;
  return {
    support_url: typeof payload.support_url === 'string' ? payload.support_url : 'mailto:info@zippio.com.au',
    install_url: typeof payload.install_url === 'string' ? payload.install_url : 'mailto:info@zippio.com.au',
  };
}

export async function buildWebsiteWidgetConfig(
  proxyBaseUrl: string,
  photoUrl: string,
  partialLabels: Partial<ZiaWidgetLabels> = {},
): Promise<ZiaWebsiteConfig> {
  const remote = await fetchWebsitePublicConfig(proxyBaseUrl);

  return {
    mode: 'website',
    photoUrl,
    proxyBaseUrl: proxyBaseUrl.replace(/\/$/, ''),
    visitorId: getOrCreateVisitorId(),
    licensed: true,
    installUrl: remote.install_url,
    supportUrl: remote.support_url,
    labels: { ...defaultWebsiteLabels, ...partialLabels },
  };
}

export async function sendWebsiteMessage(
  config: ZiaWebsiteConfig,
  message: string,
  history: ZiaChatTurn[],
  screenshot: ZiaScreenshotPayload | null = null,
): Promise<string> {
  const url = `${config.proxyBaseUrl}/website-chat`;
  const requestBody: Record<string, unknown> = {
    visitor_id: config.visitorId,
    message,
    history,
  };
  if (screenshot !== null) {
    requestBody.screenshot = screenshot;
  }

  const response = await fetch(url, {
    method: 'POST',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
    },
    body: JSON.stringify(requestBody),
  });

  const responseBody = (await response.json()) as { reply?: string; message?: string };

  if (!response.ok) {
    const text = typeof responseBody.message === 'string' ? responseBody.message : config.labels.errorGeneric;
    throw new Error(text);
  }

  const reply = typeof responseBody.reply === 'string' ? responseBody.reply : '';
  if (reply === '') {
    throw new Error(config.labels.errorGeneric);
  }

  return reply;
}