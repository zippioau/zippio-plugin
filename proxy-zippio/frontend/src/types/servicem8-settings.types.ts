export type ServiceM8Settings = {
  id: number;
  client_id: string | null;
  has_client_secret: boolean;
  client_secret: string | null;
  redirect_uri: string;
  oauth_enabled: boolean;
  updated_at: string | null;
};

export type UpdateServiceM8SettingsPayload = {
  client_id?: string | null;
  client_secret?: string;
  oauth_enabled?: boolean;
};

export type ServiceM8SettingsFormSubmit = {
  payload: UpdateServiceM8SettingsPayload;
};
