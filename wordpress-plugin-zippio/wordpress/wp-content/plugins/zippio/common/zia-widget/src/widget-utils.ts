import type { ZiaWidgetConfig } from './types';

export function isComposerEnabled(config: ZiaWidgetConfig): boolean {
  return config.mode === 'website' || config.licensed;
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