import { normalizeHandoff } from './handoff';
import { readVisibleZippioAdminErrorText } from './plugin-admin-error-text';
import { historyTurnsForChatRequest } from './widget-utils';
import type { ZiaChatTurn, ZiaPluginConfig, ZiaPluginMessageResult } from './types';

export async function sendPluginMessage(
  config: ZiaPluginConfig,
  message: string,
  history: ZiaChatTurn[],
  screenshots: File[] = [],
): Promise<ZiaPluginMessageResult> {
  const body = new FormData();
  body.append('action', config.ajaxAction);
  body.append('nonce', config.nonce);
  body.append('message', message);
  body.append('history', JSON.stringify(historyTurnsForChatRequest(history)));
  body.append('error_text', readVisibleZippioAdminErrorText());
  if (screenshots.length === 1) {
    const file = screenshots[0];
    body.append('screenshot', file, file.name);
  } else if (screenshots.length > 1) {
    for (const file of screenshots) {
      body.append('screenshots[]', file, file.name);
    }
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
    data?: { reply?: string; handoff?: string | null; message?: string };
    message?: string;
  };

  if (record.success && record.data?.reply) {
    return {
      reply: record.data.reply,
      handoff: normalizeHandoff(record.data.handoff ?? null),
    };
  }

  if (typeof record.data?.message === 'string' && record.data.message !== '') {
    throw new Error(record.data.message);
  }

  if (typeof record.message === 'string' && record.message !== '') {
    throw new Error(record.message);
  }

  throw new Error(config.labels.errorGeneric);
}

const introMarkMaxAttempts = 3;

export async function markAfterSetupIntroPlayed(config: ZiaPluginConfig): Promise<boolean> {
  if (config.introMarkAjaxAction === '') {
    return true;
  }

  for (let attempt = 0; attempt < introMarkMaxAttempts; attempt += 1) {
    try {
      const body = new FormData();
      body.append('action', config.introMarkAjaxAction);
      body.append('nonce', config.nonce);

      const response = await fetch(config.ajaxUrl, {
        method: 'POST',
        body,
        credentials: 'same-origin',
      });

      let payload: unknown;
      try {
        payload = await response.json();
      } catch {
        payload = null;
      }

      if (
        response.ok &&
        typeof payload === 'object' &&
        payload !== null &&
        (payload as { success?: boolean }).success === true
      ) {
        return true;
      }
    } catch {
      // retry below
    }

    if (attempt < introMarkMaxAttempts - 1) {
      await new Promise((resolve) => {
        window.setTimeout(resolve, 250 * (attempt + 1));
      });
    }
  }

  return false;
}

export async function markWaitlistOfferClosed(config: ZiaPluginConfig): Promise<void> {
  if (config.waitlistCloseAjaxAction === '') {
    return;
  }

  const body = new FormData();
  body.append('action', config.waitlistCloseAjaxAction);
  body.append('nonce', config.nonce);

  await fetch(config.ajaxUrl, {
    method: 'POST',
    body,
    credentials: 'same-origin',
  });
}