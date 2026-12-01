export type SmtpSettings = {
  id: number;
  host: string | null;
  port: number | null;
  username: string | null;
  has_password: boolean;
  password: string | null;
  from_address: string | null;
  from_name: string | null;
  updated_at: string | null;
};

export type UpdateSmtpSettingsPayload = {
  host?: string | null;
  port?: number | null;
  username?: string | null;
  password?: string;
  from_address?: string | null;
  from_name?: string | null;
};

export type SmtpSettingsFormSubmit = {
  payload: UpdateSmtpSettingsPayload;
};
