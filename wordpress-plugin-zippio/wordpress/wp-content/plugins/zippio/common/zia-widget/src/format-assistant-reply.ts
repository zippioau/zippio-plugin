/** Normalises assistant copy for display (server applies the same rules). */
export function formatAssistantReplyForDisplay(content: string): string {
  let text = content.trim();
  if (text === '') {
    return '';
  }

  text = text.replace(
    /\n?\s*"?handoff"?\s*:\s*(?:null|"?waitlist"?|"?website_quote"?|"?install"?|"?websites_seo"?|"?contact"?|"?support"?)\.?\s*$/iu,
    '',
  );
  text = text.replace(
    /\n?\s*Handoff\s*:\s*(?:null|waitlist|website[_ ]quote|install|websites[_ ]seo|contact|support)\b\.?\s*$/iu,
    '',
  );
  text = text.replace(/\*\*([^*]+)\*\*/g, '$1');
  text = text.replace(/\bin the (?:chat )?footer below\b/giu, 'in this chat');
  text = text.replace(/\bbelow in the (?:chat )?footer\b/giu, 'in this chat');
  text = text.replace(
    /\bUse Book and pay for an install in the footer below\.?/giu,
    'Tap the Install button in this chat to book, or Contact us if you prefer.',
  );

  return text.trimEnd();
}