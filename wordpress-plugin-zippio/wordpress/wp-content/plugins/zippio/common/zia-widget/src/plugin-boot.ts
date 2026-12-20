import { readVisibleZippioAdminErrorText } from './plugin-admin-error-text';
import type { ZiaScreenshotPayload } from './screenshot';
import type { ZiaChatTurn, ZiaPluginConfig } from './types';

const historyLimit = 12;

export async function sendPluginMessage(
  config: ZiaPluginConfig,
  message: string,
  history: ZiaChatTurn[],
  screenshots: ZiaScreenshotPayload[] = [],
): Promise<string> {
  const body = new FormData();
  body.append('action', config.ajaxAction);
  body.append('nonce', config.nonce);
  body.append('message', message);
  body.append('history', JSON.stringify(history.slice(-historyLimit)));
  body.append('error_text', readVisibleZippioAdminErrorText());
  if (screenshots.length > 0) {
    body.append('screenshots', JSON.stringify(screenshots));
  }

  const response = await fetch(config.ajaxUrl, {
    method: 'POST',
    body,
    credentials: 'same-origin',
  });

  let payload: unknown;
  try {
    payload = await response.json();
  } catch (parseError) {
    if (parseError instanceof Error) {
      throw new Error(config.labels.errorGeneric);
    }
    throw new Error(config.labels.errorGeneric);
  }

  if (!response.ok || typeof payload !== 'object' || payload === null) {
    throw new Error(config.labels.errorGeneric);
  }

  const record = payload as {
    success?: boolean;
    data?: { reply?: string; message?: string };
    message?: string;
  };

  if (record.success && record.data?.reply) {
    return record.data.reply;
  }

  if (typeof record.data?.message === 'string' && record.data.message !== '') {
    throw new Error(record.data.message);
  }

  if (typeof record.message === 'string' && record.message !== '') {
    throw new Error(record.message);
  }

  throw new Error(config.labels.errorGeneric);
}