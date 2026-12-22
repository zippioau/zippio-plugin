export const DEFAULT_SUPPORT_EMAIL = 'support@zippio.com.au';

export function emailFromMailto(mailtoUrl: string): string {
  const trimmed = mailtoUrl.trim();
  if (!/^mailto:/i.test(trimmed)) {
    return '';
  }

  const address = trimmed.slice('mailto:'.length).split('?')[0]?.trim() ?? '';

  return address;
}

/** Replaces `%s` in theme/plugin-localized templates with the address from proxy config. */
export function formatSupportLabel(template: string, mailtoUrl: string): string {
  const email = emailFromMailto(mailtoUrl);
  const resolved = email !== '' ? email : DEFAULT_SUPPORT_EMAIL;

  if (template.includes('%s')) {
    return template.replace('%s', resolved);
  }

  if (email !== '') {
    return `Email ${email}`;
  }

  return template;
}