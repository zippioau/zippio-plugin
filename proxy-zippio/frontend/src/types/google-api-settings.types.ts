export type GoogleApiSettings = {
  id: number;
  has_google_api_key: boolean;
  google_api_key: string | null;
  places_enabled: boolean;
  has_billing_credentials: boolean;
  billing_account_name: string | null;
  min_balance_threshold: number | null;
  balance_notification_email: string | null;
  balance_notifications_enabled: boolean;
  last_known_balance: number | null;
  last_balance_checked_at: string | null;
  updated_at: string | null;
};

export type UpdateGoogleApiSettingsPayload = {
  google_api_key?: string;
  places_enabled?: boolean;
  min_balance_threshold?: number | null;
  balance_notification_email?: string | null;
  balance_notifications_enabled?: boolean;
};

export type GoogleApiSettingsFormSubmit = {
  payload: UpdateGoogleApiSettingsPayload;
  billingCredentialsFile: File | null;
};
