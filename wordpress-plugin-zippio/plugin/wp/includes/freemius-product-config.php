<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

if (!function_exists('zippio_freemius_product_defaults')) {
  /**
   * Freemius product credential defaults.
   *
   * Local development: keep placeholders here; set ZIPPIO_FS_ID and
   * ZIPPIO_FS_PUBLIC_KEY in .env (docker-compose passes them into WordPress).
   * Production ZIP: `make plugin-wp-zip` overwrites this file in the release copy
   * with values from .env — the repo copy is never edited by the build.
   *
   * @return array{id: int, public_key: string, slug: string, wp_org_gatekeeper: string, trial: array{days: int, is_require_payment: bool}}
   */
  function zippio_freemius_product_defaults(): array {
    return [
      'id' => 0,
      'public_key' => 'pk_PLACEHOLDER',
      'slug' => 'zippio',
      'wp_org_gatekeeper' => '',
      'trial' => [
        'days' => 7,
        'is_require_payment' => true,
      ],
    ];
  }
}
