import { errorFromJsonResponse, isJsonRecord, readResponseJson } from './fetch-json';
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

  const payload = await readResponseJson(response, config.labels.errorGeneric);

  if (response.ok && isJsonRecord(payload) && typeof payload.message === 'string' && payload.message !== '') {
    return payload.message;
  }

  throw errorFromJsonResponse(response, payload, config.labels.errorGeneric);
}