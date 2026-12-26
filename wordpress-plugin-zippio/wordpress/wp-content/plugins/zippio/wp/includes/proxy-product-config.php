<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

if (!function_exists('zippio_proxy_product_defaults')) {
  /**
   * Hosted proxy URL defaults for production ZIP installs.
   *
   * Local development: keep empty strings here; set ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL and
   * ZIPPIO_PLACES_PROXY_URL in .env (docker-compose passes them into WordPress).
   * Production ZIP: `make plugin-wp-zip` overwrites this file in the release copy
   * with values from .env.production (or .env) — the repo copy is never edited by the build.
   *
   * @return array{servicem8_oauth_proxy_base_url: string, places_proxy_url: string, zia_proxy_base_url: string, install_checkout_url: string}
   */
  function zippio_proxy_product_defaults(): array {
    return [
      'servicem8_oauth_proxy_base_url' => '',
      'places_proxy_url' => '',
      'zia_proxy_base_url' => '',
      'install_checkout_url' => '',
    ];
  }
}
