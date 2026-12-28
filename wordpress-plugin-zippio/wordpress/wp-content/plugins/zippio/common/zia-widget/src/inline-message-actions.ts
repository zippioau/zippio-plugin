export const INSTALL_HANDOFF_CLASS = 'zippio-zia-actions__install--handoff';
export const WEBSITES_SEO_HANDOFF_CLASS = 'zippio-zia-actions__websites--handoff';

export type ZiaInlineActionTemplates = {
  registerInterest: HTMLButtonElement;
  websiteQuoteOffer: HTMLElement;
  installLink: HTMLAnchorElement;
  contactLink: HTMLAnchorElement;
  websitesSeoLink: HTMLAnchorElement;
  supportLink: HTMLAnchorElement;
};

export function ensureMessageActionsRow(message: HTMLElement): HTMLElement {
  let actions = message.querySelector<HTMLElement>('.zippio-zia-message__actions');
  if (!actions) {
    actions = document.createElement('div');
    actions.className = 'zippio-zia-message__actions';
    message.append(actions);
    message.classList.add('zippio-zia-message--has-actions');
  }
  return actions;
}

export function appendActionGroup(actionsRow: HTMLElement): HTMLElement {
  const group = document.createElement('div');
  group.className = 'zippio-zia-message__action-group';
  actionsRow.append(group);
  return group;
}

export function cloneVisibleRegisterButton(template: HTMLButtonElement): HTMLButtonElement {
  const button = template.cloneNode(true) as HTMLButtonElement;
  button.hidden = false;
  button.classList.remove('zippio-zia-actions__register--hidden');
  return button;
}

export function cloneVisibleWebsiteQuoteOffer(template: HTMLElement): HTMLElement {
  const block = template.cloneNode(true) as HTMLElement;
  block.hidden = false;
  block.classList.remove('zippio-zia-actions__website-quote--hidden');
  for (const button of block.querySelectorAll<HTMLButtonElement>('.zippio-zia-actions__quote, .zippio-zia-actions__quote-no')) {
    button.hidden = false;
    button.classList.remove('zippio-zia-actions__quote--hidden', 'zippio-zia-actions__quote-no--hidden');
  }
  return block;
}

export function cloneVisibleInstallLink(
  template: HTMLAnchorElement,
  options: { handoffEmphasis: boolean },
): HTMLAnchorElement {
  const link = template.cloneNode(true) as HTMLAnchorElement;
  link.hidden = false;
  link.classList.remove('zippio-zia-actions__install--hidden');
  link.classList.toggle(INSTALL_HANDOFF_CLASS, options.handoffEmphasis);
  return link;
}

export function cloneVisibleContactLink(template: HTMLAnchorElement): HTMLAnchorElement {
  const link = template.cloneNode(true) as HTMLAnchorElement;
  link.hidden = false;
  link.classList.remove('zippio-zia-actions__contact--hidden');
  return link;
}

export function cloneVisibleWebsitesSeoLink(
  template: HTMLAnchorElement,
  options: { handoffEmphasis: boolean },
): HTMLAnchorElement {
  const link = template.cloneNode(true) as HTMLAnchorElement;
  link.hidden = false;
  link.classList.remove('zippio-zia-actions__websites--hidden');
  link.classList.toggle(WEBSITES_SEO_HANDOFF_CLASS, options.handoffEmphasis);
  return link;
}

export function cloneVisibleSupportLink(template: HTMLAnchorElement): HTMLAnchorElement {
  const link = template.cloneNode(true) as HTMLAnchorElement;
  link.hidden = false;
  link.classList.remove('zippio-zia-actions__support--hidden');
  return link;
}

export function hideWebsiteQuoteBlock(block: HTMLElement): void {
  block.hidden = true;
  block.classList.add('zippio-zia-actions__website-quote--hidden');
  for (const button of block.querySelectorAll<HTMLButtonElement>('.zippio-zia-actions__quote, .zippio-zia-actions__quote-no')) {
    button.hidden = true;
    button.classList.add('zippio-zia-actions__quote--hidden', 'zippio-zia-actions__quote-no--hidden');
  }
}

export function hideWebsiteQuoteBlocksIn(root: ParentNode): void {
  for (const block of root.querySelectorAll<HTMLElement>('.zippio-zia-actions__website-quote')) {
    hideWebsiteQuoteBlock(block);
  }
}

export function removeWebsiteQuoteUiIn(root: ParentNode): void {
  for (const block of root.querySelectorAll<HTMLElement>('.zippio-zia-actions__website-quote')) {
    block.remove();
  }
  for (const form of root.querySelectorAll<HTMLFormElement>('.zippio-zia-quote.zippio-zia-handoff-form--inline')) {
    form.remove();
  }
}

export function hideRegisterButtonsIn(root: ParentNode): void {
  for (const button of root.querySelectorAll<HTMLButtonElement>('.zippio-zia-actions__register')) {
    button.hidden = true;
    button.classList.add('zippio-zia-actions__register--hidden');
  }
}

export function cloneVisibleWaitlistForm(template: HTMLFormElement): HTMLFormElement {
  return cloneVisibleHandoffForm(template);
}

export function cloneVisibleQuoteForm(template: HTMLFormElement): HTMLFormElement {
  return cloneVisibleHandoffForm(template);
}

function cloneVisibleHandoffForm<T extends HTMLFormElement>(template: T): T {
  const form = template.cloneNode(true) as T;
  form.hidden = false;
  form.classList.remove('zippio-zia-waitlist--hidden', 'zippio-zia-quote--hidden');
  form.classList.add('zippio-zia-handoff-form--inline');
  return form;
}

export function isHandoffFormTemplate(node: ParentNode | null): boolean {
  return node?.closest('.zippio-zia-actions--templates') != null;
}