export const ZIA_LLM_API_FORMAT_ANTHROPIC_MESSAGES = 'anthropic_messages' as const;

export const ZIA_LLM_API_FORMAT_OPENAI_CHAT_COMPLETIONS = 'openai_chat_completions' as const;

export const ZIA_LLM_API_FORMAT_OPTIONS = [
  {
    value: ZIA_LLM_API_FORMAT_ANTHROPIC_MESSAGES,
    label: 'Anthropic Messages (Claude)',
    defaultApiUrl: 'https://api.anthropic.com/v1/messages',
  },
  {
    value: ZIA_LLM_API_FORMAT_OPENAI_CHAT_COMPLETIONS,
    label: 'OpenAI-compatible (Chat Completions)',
    defaultApiUrl: 'https://api.openai.com/v1/chat/completions',
  },
] as const;

export type ZiaLlmApiFormat = typeof ZIA_LLM_API_FORMAT_OPTIONS[number]['value'];

export type ZiaSettings = {
  id: number;
  has_llm_api_key: boolean;
  llm_api_key: string | null;
  llm_api_url: string;
  llm_api_format: ZiaLlmApiFormat;
  llm_model_id: string;
  website_daily_cap: number;
  plugin_setup_daily_cap: number;
  plugin_post_setup_daily_cap: number;
  support_email: string;
  install_email: string;
  install_checkout_url: string | null;
  websites_seo_url: string | null;
  contact_url: string | null;
  waitlist_email: string;
  website_quote_recipients: string[];
  marketing_cors_origins: string[];
  price_currency: string | null;
  price_subscription_monthly: number | string | null;
  price_subscription_yearly: number | string | null;
  price_wordpress_tune_up: number | string | null;
  price_professional_install: number | string | null;
  price_website_quote_from: number | string | null;
  updated_at?: string | null;
};

export const ZIA_PRICE_PLACEHOLDER_HINTS = [
  '{{price_subscription_monthly}}',
  '{{price_subscription_yearly}}',
  '{{price_wordpress_tune_up}}',
  '{{price_professional_install}}',
  '{{price_website_quote_from}}',
] as const;

export type TestZiaLlmPayload = {
  llm_api_format: ZiaLlmApiFormat;
  llm_api_url: string;
  llm_model_id: string;
  llm_api_key?: string;
};

export type TestZiaLlmResponse = {
  success: boolean;
  message?: string;
  reply_preview?: string;
};

export type UpdateZiaSettingsPayload = {
  llm_api_key?: string | null;
  llm_api_url?: string;
  llm_api_format?: ZiaLlmApiFormat;
  llm_model_id?: string;
  website_daily_cap?: number;
  plugin_setup_daily_cap?: number;
  plugin_post_setup_daily_cap?: number;
  support_email?: string;
  install_email?: string;
  install_checkout_url?: string | null;
  websites_seo_url?: string | null;
  contact_url?: string | null;
  waitlist_email?: string;
  website_quote_recipients?: string[];
  marketing_cors_origins?: string[];
  price_currency?: string | null;
  price_subscription_monthly?: number | null;
  price_subscription_yearly?: number | null;
  price_wordpress_tune_up?: number | null;
  price_professional_install?: number | null;
  price_website_quote_from?: number | null;
};

export type ZiaKnowledgePack = {
  id: number;
  plugin_version: string | null;
  body: string;
  is_fallback: boolean;
  updated_at?: string | null;
};

export type CreateZiaKnowledgePackPayload = {
  plugin_version?: string | null;
  body: string;
  is_fallback?: boolean;
};

export type UpdateZiaKnowledgePackPayload = {
  plugin_version?: string | null;
  body?: string;
  is_fallback?: boolean;
};

export type ZiaServiceM8Connection = {
  connected: boolean;
  expires_at?: string | null;
  updated_at?: string | null;
};

export type ZiaSettingsFormSubmit = {
  payload: UpdateZiaSettingsPayload;
};

export type ZiaChatLogTranscript = Record<string, unknown>;

export type ZiaChatLog = {
  id: number;
  channel: string;
  install_id?: number | null;
  visitor_id?: string | null;
  cap_bucket?: string | null;
  plugin_version?: string | null;
  model_id?: string | null;
  knowledge_pack_id?: number | null;
  transcript: ZiaChatLogTranscript;
  created_at?: string | null;
};

export type ZiaChatLogsQueryParams = {
  page?: number;
  per_page?: number;
  created_from?: string;
  created_to?: string;
};