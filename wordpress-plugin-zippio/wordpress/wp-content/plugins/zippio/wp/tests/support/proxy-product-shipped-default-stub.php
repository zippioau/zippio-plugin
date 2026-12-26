<?php

declare(strict_types=1);

/**
 * Stubs shipped proxy defaults before zippio.php loads proxy-product-config.php.
 *
 * @return array{servicem8_oauth_proxy_base_url: string, places_proxy_url: string, zia_proxy_base_url: string, install_checkout_url: string}
 */
function zippio_proxy_product_defaults(): array {
  return [
    'servicem8_oauth_proxy_base_url' => '',
    'places_proxy_url' => '',
    'zia_proxy_base_url' => '',
    'install_checkout_url' => 'https://shipped-default.test/install',
  ];
}