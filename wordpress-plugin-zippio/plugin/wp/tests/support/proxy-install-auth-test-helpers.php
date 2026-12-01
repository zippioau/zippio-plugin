<?php

declare(strict_types=1);

/**
 * Shared Freemius install-auth fixtures for proxy integration PHPUnit tests.
 */
function zippio_test_proxy_install_auth_constants(): array {
  return [
    'product_id' => 9001,
    'install_id' => '12345',
    'install_uid' => 'a1b2c3d4e5f6789012345678abcdef01',
    'install_secret' => 'fs-install-secret-for-tests',
  ];
}

function zippio_test_configure_proxy_install_auth(
  string $site_url = 'https://example.com',
  ?array $overrides = null,
): \Zippio_Test_Freemius_Stub {
  if (!defined('ZIPPIO_FS_ID')) {
    define('ZIPPIO_FS_ID', 9001);
  }

  $stub = zippio_test_configure_active_license();
  $stub->site_url = $site_url;
  \Zippio_License::invalidate_cache();

  $context = array_merge(zippio_test_proxy_install_auth_constants(), $overrides ?? []);
  \Zippio_Proxy_Install_Auth::set_test_install_context($context);

  return $stub;
}

function zippio_test_configure_proxy_install_auth_expired(
  string $site_url = 'https://example.com',
): \Zippio_Test_Freemius_Stub {
  if (!defined('ZIPPIO_FS_ID')) {
    define('ZIPPIO_FS_ID', 9001);
  }

  $stub = zippio_test_configure_expired_license();
  $stub->site_url = $site_url;
  \Zippio_License::invalidate_cache();

  \Zippio_Proxy_Install_Auth::set_test_install_context(zippio_test_proxy_install_auth_constants());

  return $stub;
}

function zippio_test_define_servicem8_proxy_base_url(string $base_url): void {
  if (!defined('ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL')) {
    define('ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL', $base_url);
  }
}

function zippio_test_define_servicem8_proxy_for_tests(
  string $base_url,
  string $site_url = 'https://crm.example.com',
): void {
  zippio_test_define_servicem8_proxy_base_url($base_url);
  zippio_test_configure_proxy_install_auth($site_url);
}
