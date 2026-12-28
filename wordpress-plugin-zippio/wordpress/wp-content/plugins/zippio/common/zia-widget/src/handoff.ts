import type { ZiaHandoff } from './types';

const allowedHandoffs = new Set<ZiaHandoff>([
  'waitlist',
  'website_quote',
  'install',
  'websites_seo',
  'contact',
]);

export function normalizeHandoff(value: unknown): ZiaHandoff | null {
  if (typeof value !== 'string') {
    return null;
  }

  return allowedHandoffs.has(value as ZiaHandoff) ? (value as ZiaHandoff) : null;
}