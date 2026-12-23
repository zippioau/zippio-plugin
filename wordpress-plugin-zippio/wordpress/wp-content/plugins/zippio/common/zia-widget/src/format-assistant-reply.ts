/** Normalises assistant copy for display (server applies the same rules). */
export function formatAssistantReplyForDisplay(content: string): string {
  let text = content.trim();
  if (text === '') {
    return '';
  }

  text = text.replace(
    /\n?\s*"?handoff"?\s*:\s*(?:null|"?waitlist"?|"?website_quote"?|"?install"?|"?websites_seo"?)\.?\s*$/iu,
    '',
  );
  text = text.replace(
    /\n?\s*Handoff\s*:\s*(?:null|waitlist|website[_ ]quote|install|websites[_ ]seo)\b\.?\s*$/iu,
    '',
  );
  text = text.replace(/\*\*([^*]+)\*\*/g, '$1');

  return text.trimEnd();
}