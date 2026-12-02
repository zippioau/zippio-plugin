export interface ProxyAlertSettings {
  id: number;
  recipients: string[];
  throttle_minutes: number;
  updated_at: string | null;
}

export interface UpdateProxyAlertSettingsPayload {
  recipients: string[];
  throttle_minutes: number;
}

export interface ProxyAlertSettingsFormSubmit {
  payload: UpdateProxyAlertSettingsPayload;
}

export interface ProxyAlertTestResponse {
  success: boolean;
  sent: boolean;
  message?: string;
}