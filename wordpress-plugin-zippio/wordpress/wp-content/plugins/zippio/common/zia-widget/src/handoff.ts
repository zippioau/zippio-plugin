import type { ZiaHandoff } from './types';

const allowedHandoffs = new Set<ZiaHandoff>([
  'waitlist',
  'website_quote',
  'install',
  'websites_seo',
  'contact',
  'support',
]);

export function normalizeHandoff(value: unknown): ZiaHandoff | null {
  if (typeof value !== 'string') {
    return null;
  }

  return allowedHandoffs.has(value as ZiaHandoff) ? (value as ZiaHandoff) : null;
}

/** Mirrors proxy `ZiaChatHandoffParser` when the model omits or nulls `handoff`. */
export function inferHandoffFromReply(reply: string): ZiaHandoff | null {
  if (replySuggestsWebsiteQuoteHandoff(reply)) {
    return 'website_quote';
  }

  if (/\bInstall button\b/u.test(reply)) {
    return 'install';
  }

  if (/\bWebsites?\s*(?:&|and)\s*SEO\b/ui.test(reply)) {
    return 'websites_seo';
  }

  if (/\bRegister interest\b/ui.test(reply)) {
    return 'waitlist';
  }

  if (/\bEmail support\b/ui.test(reply) || /\bsupport team\b/ui.test(reply)) {
    return 'support';
  }

  if (/\bContact us\b/ui.test(reply)) {
    return 'contact';
  }

  return null;
}

function replySuggestsWebsiteQuoteHandoff(reply: string): boolean {
  if (
    (/\b(?:tap|hit|press)\s+(?:the\s+)?yes\b/ui.test(reply) || /\byes or no\b/ui.test(reply)) &&
    /\bnew website\b/ui.test(reply)
  ) {
    return true;
  }

  return /Interested in a new website\?/iu.test(reply);
}