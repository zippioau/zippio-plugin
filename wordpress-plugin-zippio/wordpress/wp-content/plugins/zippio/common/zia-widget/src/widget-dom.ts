export type ZiaWidgetElements = {
  launcher: HTMLButtonElement;
  panel: HTMLElement;
  close: HTMLButtonElement;
  panelBody: HTMLElement;
  transcript: HTMLElement;
  input: HTMLTextAreaElement;
  send: HTMLButtonElement;
  attach: HTMLButtonElement;
  fileInput: HTMLInputElement;
  attachmentPreviews: HTMLElement;
  needHelp: HTMLButtonElement;
  licenseNotice: HTMLElement;
  waitlistForm: HTMLFormElement;
  registerInterest: HTMLButtonElement;
  websiteQuoteOffer: HTMLElement;
  waitlistName: HTMLInputElement;
  waitlistBusiness: HTMLInputElement;
  waitlistEmail: HTMLInputElement;
  waitlistPhone: HTMLInputElement;
  waitlistWebsite: HTMLInputElement;
  waitlistCancel: HTMLButtonElement;
  waitlistSubmit: HTMLButtonElement;
  composer: HTMLElement;
  actionTemplates: HTMLElement;
  quoteForm: HTMLFormElement;
  quoteYes: HTMLButtonElement;
  quoteNo: HTMLButtonElement;
  quoteName: HTMLInputElement;
  quoteBusiness: HTMLInputElement;
  quoteEmail: HTMLInputElement;
  quotePhone: HTMLInputElement;
  quoteWebsite: HTMLInputElement;
  quoteCancel: HTMLButtonElement;
  quoteSubmit: HTMLButtonElement;
  installLink: HTMLAnchorElement;
  contactLink: HTMLAnchorElement;
  websitesSeoLink: HTMLAnchorElement;
  supportLink: HTMLAnchorElement;
};

export function queryZiaWidgetElements(root: HTMLElement): ZiaWidgetElements | null {
  const launcher = root.querySelector<HTMLButtonElement>('.zippio-zia-launcher');
  const panel = root.querySelector<HTMLElement>('.zippio-zia-panel');
  const close = root.querySelector<HTMLButtonElement>('.zippio-zia-panel__close');
  const panelBody = root.querySelector<HTMLElement>('.zippio-zia-panel__body');
  const transcript = root.querySelector<HTMLElement>('.zippio-zia-transcript');
  const input = root.querySelector<HTMLTextAreaElement>('.zippio-zia-composer__input');
  const send = root.querySelector<HTMLButtonElement>('.zippio-zia-composer__send');
  const attach = root.querySelector<HTMLButtonElement>('.zippio-zia-composer__attach');
  const fileInput = root.querySelector<HTMLInputElement>('.zippio-zia-composer__file');
  const attachmentPreviews = root.querySelector<HTMLElement>('.zippio-zia-composer__previews');
  const needHelp = root.querySelector<HTMLButtonElement>('.zippio-zia-need-help');
  const licenseNotice = root.querySelector<HTMLElement>('.zippio-zia-license-notice');
  const waitlistForm = root.querySelector<HTMLFormElement>('.zippio-zia-waitlist');
  const registerInterest = root.querySelector<HTMLButtonElement>('.zippio-zia-actions__register');
  const websiteQuoteOffer = root.querySelector<HTMLElement>('.zippio-zia-actions__website-quote');
  const waitlistName = root.querySelector<HTMLInputElement>('.zippio-zia-waitlist__name');
  const waitlistBusiness = root.querySelector<HTMLInputElement>('.zippio-zia-waitlist__business');
  const waitlistEmail = root.querySelector<HTMLInputElement>('.zippio-zia-waitlist__email');
  const waitlistPhone = root.querySelector<HTMLInputElement>('.zippio-zia-waitlist__phone');
  const waitlistWebsite = root.querySelector<HTMLInputElement>('.zippio-zia-waitlist__website');
  const waitlistCancel = root.querySelector<HTMLButtonElement>('.zippio-zia-waitlist__cancel');
  const waitlistSubmit = root.querySelector<HTMLButtonElement>('.zippio-zia-waitlist__submit');
  const composer = root.querySelector<HTMLElement>('.zippio-zia-composer');
  const actionTemplates = root.querySelector<HTMLElement>('.zippio-zia-actions--templates');
  const quoteForm = root.querySelector<HTMLFormElement>('.zippio-zia-quote');
  const quoteYes = root.querySelector<HTMLButtonElement>('.zippio-zia-actions__quote');
  const quoteNo = root.querySelector<HTMLButtonElement>('.zippio-zia-actions__quote-no');
  const quoteName = root.querySelector<HTMLInputElement>('.zippio-zia-quote__name');
  const quoteBusiness = root.querySelector<HTMLInputElement>('.zippio-zia-quote__business');
  const quoteEmail = root.querySelector<HTMLInputElement>('.zippio-zia-quote__email');
  const quotePhone = root.querySelector<HTMLInputElement>('.zippio-zia-quote__phone');
  const quoteWebsite = root.querySelector<HTMLInputElement>('.zippio-zia-quote__website');
  const quoteCancel = root.querySelector<HTMLButtonElement>('.zippio-zia-quote__cancel');
  const quoteSubmit = root.querySelector<HTMLButtonElement>('.zippio-zia-quote__submit');
  const installLink = root.querySelector<HTMLAnchorElement>('.zippio-zia-actions__install');
  const contactLink = root.querySelector<HTMLAnchorElement>('.zippio-zia-actions__contact');
  const websitesSeoLink = root.querySelector<HTMLAnchorElement>('.zippio-zia-actions__websites');
  const supportLink = root.querySelector<HTMLAnchorElement>('.zippio-zia-actions__support');

  if (
    !launcher ||
    !panel ||
    !close ||
    !panelBody ||
    !transcript ||
    !input ||
    !send ||
    !attach ||
    !fileInput ||
    !attachmentPreviews ||
    !needHelp ||
    !licenseNotice ||
    !waitlistForm ||
    !registerInterest ||
    !websiteQuoteOffer ||
    !waitlistName ||
    !waitlistBusiness ||
    !waitlistEmail ||
    !waitlistPhone ||
    !waitlistWebsite ||
    !waitlistCancel ||
    !waitlistSubmit ||
    !composer ||
    !actionTemplates ||
    !quoteForm ||
    !quoteYes ||
    !quoteNo ||
    !quoteName ||
    !quoteBusiness ||
    !quoteEmail ||
    !quotePhone ||
    !quoteWebsite ||
    !quoteCancel ||
    !quoteSubmit ||
    !installLink ||
    !contactLink ||
    !websitesSeoLink ||
    !supportLink
  ) {
    return null;
  }

  return {
    launcher,
    panel,
    close,
    panelBody,
    transcript,
    input,
    send,
    attach,
    fileInput,
    attachmentPreviews,
    needHelp,
    licenseNotice,
    waitlistForm,
    registerInterest,
    websiteQuoteOffer,
    waitlistName,
    waitlistBusiness,
    waitlistEmail,
    waitlistPhone,
    waitlistWebsite,
    waitlistCancel,
    waitlistSubmit,
    composer,
    actionTemplates,
    quoteForm,
    quoteYes,
    quoteNo,
    quoteName,
    quoteBusiness,
    quoteEmail,
    quotePhone,
    quoteWebsite,
    quoteCancel,
    quoteSubmit,
    installLink,
    contactLink,
    websitesSeoLink,
    supportLink,
  };
}