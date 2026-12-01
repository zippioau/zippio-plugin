export type GoogleApiDashboardBalanceStatus =
  | 'ok'
  | 'credentials_missing'
  | 'balance_unavailable';

export type GoogleApiDashboardBalance = {
  has_billing_credentials: boolean;
  balance_usd: number | null;
  billing_account_name: string | null;
  checked_at: string | null;
  min_balance_threshold: number | null;
  status: GoogleApiDashboardBalanceStatus;
};
