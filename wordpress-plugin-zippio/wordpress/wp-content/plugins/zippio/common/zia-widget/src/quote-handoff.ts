import type { ZiaWebsiteConfig } from './types';

export type ZiaQuoteFormValues = {
  name: string;
  business: string;
  email: string;
  phone: string;
  website: string;
};

export async function submitWebsiteQuote(
  config: ZiaWebsiteConfig,
  values: ZiaQuoteFormValues,
): Promise<string> {
  const url = `${config.proxyBaseUrl}/website-quote`;
  const response = await fetch(url, {
    method: 'POST',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
    },
    body: JSON.stringify({
      visitor_id: config.visitorId,
      visitor_token: config.visitorToken,
      ...values,
    }),
  });

  const payload = (await response.json()) as { message?: string };
  if (response.ok && typeof payload.message === 'string' && payload.message !== '') {
    return payload.message;
  }

  throw new Error(config.labels.errorGeneric);
}