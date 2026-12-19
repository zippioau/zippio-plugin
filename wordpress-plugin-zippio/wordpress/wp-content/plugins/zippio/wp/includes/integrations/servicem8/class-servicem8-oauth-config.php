<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * ServiceM8 OAuth scopes and token endpoint (app credentials are on the OAuth proxy).
 */
class Zippio_ServiceM8_OAuth_Config {
  private const TOKEN_URL = 'https://go.servicem8.com/oauth/access_token';

  /** @var list<string> */
  private const SCOPES = [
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
  ];

  public function get_token_url(): string {
    return self::TOKEN_URL;
  }

  public function get_scopes(): string {
    return implode(' ', self::SCOPES);
  }
}
