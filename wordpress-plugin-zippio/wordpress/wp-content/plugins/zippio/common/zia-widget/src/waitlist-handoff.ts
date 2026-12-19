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

  const payload = (await response.json()) as {
    success?: boolean;
    data?: { message?: string };
    message?: string;
  };

  if (response.ok && payload.success && typeof payload.data?.message === 'string') {
    return payload.data.message;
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

  const payload = (await response.json()) as { message?: string };
  if (response.ok && typeof payload.message === 'string' && payload.message !== '') {
    return payload.message;
  }

  throw new Error(config.labels.errorGeneric);
}