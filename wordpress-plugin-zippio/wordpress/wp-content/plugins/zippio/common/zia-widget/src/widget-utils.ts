import type { ZiaWidgetConfig } from './types';

export function isComposerEnabled(config: ZiaWidgetConfig): boolean {
  return config.mode === 'website' || config.licensed;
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