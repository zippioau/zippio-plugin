export const DEFAULT_SUPPORT_EMAIL = 'support@zippio.com.au';

export function emailFromMailto(mailtoUrl: string): string {
  const trimmed = mailtoUrl.trim();
  if (!/^mailto:/i.test(trimmed)) {
    return '';
  }

  const address = trimmed.slice('mailto:'.length).split('?')[0]?.trim() ?? '';

  return address;
}

/** Replaces `%s` in legacy theme/plugin-localized templates with the support address. */
export function formatSupportLabel(template: string, mailtoUrl: string): string {
  if (!template.includes('%s')) {
    return template;
  }

  const email = emailFromMailto(mailtoUrl);
  const resolved = email !== '' ? email : DEFAULT_SUPPORT_EMAIL;

  return template.replace('%s', resolved);
}