export type ZiaPriceTokens = {
  price_subscription_monthly: string;
  price_subscription_yearly: string;
  price_install: string;
  price_website_quote_from: string;
  currency?: string;
};

export const ZIA_PRICE_PLACEHOLDERS = {
  subscriptionMonthly: '{{price_subscription_monthly}}',
  subscriptionYearly: '{{price_subscription_yearly}}',
  install: '{{price_install}}',
  websiteQuoteFrom: '{{price_website_quote_from}}',
} as const;

const EMPTY_PRICE_TOKENS: ZiaPriceTokens = {
  price_subscription_monthly: '',
  price_subscription_yearly: '',
  price_install: '',
  price_website_quote_from: '',
};

export function applyZiaPricePlaceholders(text: string, tokens: ZiaPriceTokens): string {
  return text
    .replaceAll(ZIA_PRICE_PLACEHOLDERS.subscriptionMonthly, tokens.price_subscription_monthly)
    .replaceAll(ZIA_PRICE_PLACEHOLDERS.subscriptionYearly, tokens.price_subscription_yearly)
    .replaceAll(ZIA_PRICE_PLACEHOLDERS.install, tokens.price_install)
    .replaceAll(ZIA_PRICE_PLACEHOLDERS.websiteQuoteFrom, tokens.price_website_quote_from);
}

export function parseZiaPriceTokens(payload: unknown): ZiaPriceTokens {
  if (typeof payload !== 'object' || payload === null) {
    return { ...EMPTY_PRICE_TOKENS };
  }

  const record = payload as Record<string, unknown>;

  const read = (key: keyof ZiaPriceTokens): string => {
    const value = record[key];
    return typeof value === 'string' ? value : '';
  };

  return {
    price_subscription_monthly: read('price_subscription_monthly'),
    price_subscription_yearly: read('price_subscription_yearly'),
    price_install: read('price_install'),
    price_website_quote_from: read('price_website_quote_from'),
    currency: read('currency'),
  };
}