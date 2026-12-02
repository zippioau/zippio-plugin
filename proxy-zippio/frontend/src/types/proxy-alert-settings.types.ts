export type ProxyAlertSettings = {
  id: number;
  recipient_one: string | null;
  recipient_two: string | null;
  throttle_minutes: number;
  updated_at: string | null;
};

export type UpdateProxyAlertSettingsPayload = {
  recipient_one: string;
  recipient_two: string;
  throttle_minutes: number;
};

export type ProxyAlertSettingsFormSubmit = {
  payload: UpdateProxyAlertSettingsPayload;
};

export type ProxyAlertTestResponse = {
  success: boolean;
  sent: boolean;
  message?: string;
};