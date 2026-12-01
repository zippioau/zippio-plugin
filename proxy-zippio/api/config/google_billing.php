<?php

return [
  'oauth_token_url' => 'https://oauth2.googleapis.com/token',
  'cloud_billing_base_url' => 'https://cloudbilling.googleapis.com/v1',
  'billing_budgets_base_url' => 'https://billingbudgets.googleapis.com/v1',
  'oauth_scopes' => [
    'https://www.googleapis.com/auth/cloud-billing.readonly',
  ],
  'credentials_storage_path' => 'google-billing/credentials.json',
];
