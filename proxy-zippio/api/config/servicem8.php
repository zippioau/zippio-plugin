<?php

return [
  'oauth_authorize_url' => 'https://go.servicem8.com/oauth/authorize',
  'oauth_token_url' => 'https://go.servicem8.com/oauth/access_token',
  'oauth_callback_path' => 'servicem8/oauth/callback',
  'operator_oauth_callback_path' => 'zia-servicem8/oauth/callback',
  'connect_hmac_ttl_seconds' => 300,
  'state_ttl_seconds' => 600,
  'handoff_code_ttl_seconds' => 120,
  // Must match ServiceM8 Store Connect scope names (see developer.servicem8.com/docs/authentication).
  // OAuth scopes requested by Zippio Proxy; keep aligned with downstream client integrations.
  // Zia operator connect — names must match developer.servicem8.com/docs/authentication (and Store Connect).
  'operator_oauth_scopes' => [
    'read_customers',
    'manage_customers',
    'read_jobs',
    'create_jobs',
    'manage_jobs',
    'read_job_notes',
    'publish_job_notes',
    'read_job_contacts',
    'manage_job_contacts',
    'manage_badges',
  ],
  'oauth_scopes' => [
    'read_staff',
    'read_job_categories',
    'read_customers',
    'manage_customers',
    'read_jobs',
    'create_jobs',
    'read_job_contacts',
    'manage_job_contacts',
    'manage_schedule',
    'manage_attachments',
  ],
];
