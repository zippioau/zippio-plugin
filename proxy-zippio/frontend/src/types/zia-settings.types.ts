export type ZiaSettings = {
  id: number;
  has_claude_api_key: boolean;
  claude_model_id: string;
  website_daily_cap: number;
  plugin_setup_daily_cap: number;
  plugin_post_setup_daily_cap: number;
  support_email: string;
  install_email: string;
  waitlist_email: string;
  website_quote_recipients: string[];
  marketing_cors_origins: string[];
  updated_at?: string | null;
};

export type UpdateZiaSettingsPayload = {
  claude_api_key?: string | null;
  claude_model_id?: string;
  website_daily_cap?: number;
  plugin_setup_daily_cap?: number;
  plugin_post_setup_daily_cap?: number;
  support_email?: string;
  install_email?: string;
  waitlist_email?: string;
  website_quote_recipients?: string[];
  marketing_cors_origins?: string[];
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