import { readVisibleZippioAdminErrorText } from './plugin-admin-error-text';
import type { ZiaScreenshotPayload } from './screenshot';
import type { ZiaChatTurn, ZiaPluginConfig } from './types';

const historyLimit = 12;

export async function sendPluginMessage(
  config: ZiaPluginConfig,
  message: string,
  history: ZiaChatTurn[],
  screenshot: ZiaScreenshotPayload | null = null,
): Promise<string> {
  const body = new FormData();
  body.append('action', config.ajaxAction);
  body.append('nonce', config.nonce);
  body.append('message', message);
  body.append('history', JSON.stringify(history.slice(-historyLimit)));
  body.append('error_text', readVisibleZippioAdminErrorText());
  if (screenshot !== null) {
    const bytes = Uint8Array.from(atob(screenshot.data), (char) => char.charCodeAt(0));
    const blob = new Blob([bytes], { type: screenshot.media_type });
    const extension = screenshot.media_type === 'image/png' ? 'png' : screenshot.media_type === 'image/webp' ? 'webp' : 'jpg';
    body.append('screenshot', blob, `screenshot.${extension}`);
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