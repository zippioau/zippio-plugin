export type ZiaChatRole = 'user' | 'assistant';

export type ZiaChatTurn = {
  role: ZiaChatRole;
  content: string;
};

export type ZiaHandoff =
  | 'waitlist'
  | 'website_quote'
  | 'install'
  | 'websites_seo'
  | 'contact'
  | 'support';

export type ZiaPluginMessageResult = {
  reply: string;
  handoff: ZiaHandoff | null;
};

export type ZiaWidgetLabels = {
  launcher: string;
  aiLabel: string;
  composerPlaceholder: string;
  attachScreenshot: string;
  screenshotAttached: string;
  /** Localized template; `%d` is replaced with the attachment count when count > 1. */
  screenshotsAttached: string;
  screenshotInvalid: string;
  /** Localized template; `%d` is the maximum number of screenshots per message. */
  screenshotTooMany: string;
  send: string;
  install: string;
  contact: string;
  websitesSeo: string;
  support: string;
  licenseRequired: string;
  sending: string;
  assistantTyping: string;
  errorGeneric: string;
  needHelp: string;
  registerInterest: string;
  waitlistName: string;
  waitlistBusiness: string;
  waitlistEmail: string;
  waitlistPhone: string;
  waitlistWebsite: string;
  waitlistSubmit: string;
  waitlistCancel: string;
  websiteQuotePrompt: string;
  websiteQuoteYes: string;
  websiteQuoteNo: string;
  quoteCurrentWebsite: string;
  quoteSubmit: string;
  quoteCancel: string;
  websiteQuoteNoTuneUp: string;
  websiteQuoteNoTuneUpWithoutInstall: string;
};

export type ZiaAfterSetupIntroCopy = {
  congratulations: string;
  waitlist_mention: string;
};

export type ZiaPluginShellMode = 'setup' | 'after_setup';

export type ZiaPluginConfig = {
  mode: 'plugin';
  photoUrl: string;
  ajaxUrl: string;
  ajaxAction: string;
  waitlistAjaxAction: string;
  nonce: string;
  licensed: boolean;
  shellMode: ZiaPluginShellMode;
  afterSetupIntro: ZiaAfterSetupIntroCopy;
  afterSetupIntroPlayed: boolean;
  introMarkAjaxAction: string;
  waitlistOfferClosed: boolean;
  waitlistCloseAjaxAction: string;
  firstOpenLine: string;
  installUrl: string;
  contactUrl: string;
  websitesSeoUrl: string;
  supportUrl: string;
  labels: ZiaWidgetLabels;
};

export type ZiaWebsiteConfig = {
  mode: 'website';
  photoUrl: string;
  proxyBaseUrl: string;
  visitorId: string;
  visitorToken: string;
  licensed: true;
  firstOpenLine: string;
  installUrl: string;
  contactUrl: string;
  websitesSeoUrl: string;
  supportUrl: string;
  labels: ZiaWidgetLabels;
};

export type ZiaWidgetConfig = ZiaPluginConfig | ZiaWebsiteConfig;