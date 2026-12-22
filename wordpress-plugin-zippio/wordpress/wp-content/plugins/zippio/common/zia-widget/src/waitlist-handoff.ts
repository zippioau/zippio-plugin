import { errorFromJsonResponse, isJsonRecord, messageFromJsonBody, readResponseJson } from './fetch-json';
import type { ZiaPluginConfig, ZiaWebsiteConfig } from './types';

export type ZiaWaitlistFormValues = {
  permission: boolean;
  name: string;
  business: string;
  email: string;
  phone: string;
  website: string;
};

export async function submitPluginWaitlist(
  config: ZiaPluginConfig,
  values: ZiaWaitlistFormValues,
): Promise<string> {
  const body = new FormData();
  body.append('action', config.waitlistAjaxAction);
  body.append('nonce', config.nonce);
  body.append('permission', values.permission ? '1' : '0');
  body.append('name', values.name);
  body.append('business', values.business);
  body.append('email', values.email);
  body.append('phone', values.phone);
  body.append('website', values.website);

  const response = await fetch(config.ajaxUrl, {
    method: 'POST',
    body,
    credentials: 'same-origin',
  });

  const payload = await readResponseJson(response, config.labels.errorGeneric);

  if (!response.ok || !isJsonRecord(payload)) {
    throw errorFromJsonResponse(response, payload, config.labels.errorGeneric);
  }

  const record = payload as {
    success?: boolean;
    data?: { message?: string };
  };

  if (record.success && typeof record.data?.message === 'string' && record.data.message !== '') {
    return record.data.message;
  }

  const errorMessage = messageFromJsonBody(payload);
  if (errorMessage !== null) {
    throw new Error(errorMessage);
  }

  throw new Error(config.labels.errorGeneric);
}

export async function submitWebsiteWaitlist(
  config: ZiaWebsiteConfig,
  values: ZiaWaitlistFormValues,
): Promise<string> {
  const url = `${config.proxyBaseUrl}/website-waitlist`;
  const response = await fetch(url, {
    method: 'POST',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
    },
    body: JSON.stringify({
      visitor_id: config.visitorId,
      visitor_token: config.visitorToken,
      permission: values.permission,
      name: values.name,
      business: values.business,
      email: values.email,
      phone: values.phone,
      website: values.website,
    }),
  });

  const payload = await readResponseJson(response, config.labels.errorGeneric);

  if (response.ok && isJsonRecord(payload) && typeof payload.message === 'string' && payload.message !== '') {
    return payload.message;
  }

  throw errorFromJsonResponse(response, payload, config.labels.errorGeneric);
}