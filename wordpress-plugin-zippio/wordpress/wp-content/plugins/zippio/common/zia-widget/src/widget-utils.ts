import { ZIA_CHAT_HISTORY_MAX_TURNS } from './widget-constants';
import type { ZiaChatTurn, ZiaWidgetConfig } from './types';

export function isComposerEnabled(config: ZiaWidgetConfig): boolean {
  return config.mode === 'website' || config.licensed;
}

export function historyTurnsForChatRequest(turns: ZiaChatTurn[]): ZiaChatTurn[] {
  return turns.slice(-ZIA_CHAT_HISTORY_MAX_TURNS);
}

export function trimChatHistoryInPlace(history: ZiaChatTurn[]): void {
  if (history.length <= ZIA_CHAT_HISTORY_MAX_TURNS) {
    return;
  }

  const trimmed = history.slice(-ZIA_CHAT_HISTORY_MAX_TURNS);
  history.splice(0, history.length, ...trimmed);
}

export function pushChatHistoryTurn(history: ZiaChatTurn[], turn: ZiaChatTurn): void {
  history.push(turn);
  trimChatHistoryInPlace(history);
}

/** Replaces `%d` in localized templates with the number of attached screenshots. */
export function formatScreenshotsAttached(template: string, count: number): string {
  if (template.includes('%d')) {
    return template.replace('%d', String(count));
  }

  return `${count} screenshots attached`;
}

export function isPublicHttpUrl(url: string): boolean {
  if (url.trim() === '') {
    return false;
  }

  try {
    const protocol = new URL(url).protocol;
    return protocol === 'http:' || protocol === 'https:';
  } catch {
    return false;
  }
}

/** Prepends https:// when the visitor omits a scheme (e.g. mysite.com.au). */
export function normalizeUserWebsiteInput(raw: string): string {
  const trimmed = raw.trim();
  if (trimmed === '') {
    return trimmed;
  }

  if (/^[a-z][a-z0-9+.-]*:/i.test(trimmed)) {
    return trimmed;
  }

  return `https://${trimmed}`;
}