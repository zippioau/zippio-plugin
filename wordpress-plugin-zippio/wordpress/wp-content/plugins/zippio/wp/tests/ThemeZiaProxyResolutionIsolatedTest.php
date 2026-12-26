<?php

declare(strict_types=1);

namespace Zippio\Tests;

/**
 * @covers ::zippio_theme_zia_proxy_configured_base_url
 */
final class ThemeZiaProxyResolutionIsolatedTest extends TestCase {
  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_configured_base_url_is_empty_in_production_without_config(): void {
    putenv('WORDPRESS_ENV=production');
    putenv('ZIPPIO_ZIA_PROXY_BASE_URL');
    putenv('ZIPPIO_PLACES_PROXY_URL');

    require dirname(__DIR__, 4).'/themes/zippio/inc/zia-widget.php';

    $this->assertSame('', zippio_theme_zia_proxy_configured_base_url());
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_configured_base_url_derives_from_places_constant_when_zia_unset(): void {
    define('ZIPPIO_PLACES_PROXY_URL', 'https://api.example.com/api/external/proxy/google');

    putenv('WORDPRESS_ENV=production');
    putenv('ZIPPIO_ZIA_PROXY_BASE_URL');
    putenv('ZIPPIO_PLACES_PROXY_URL');

    require dirname(__DIR__, 4).'/themes/zippio/inc/zia-widget.php';

    $this->assertSame(
      'https://api.example.com/api/external/proxy/zia',
      zippio_theme_zia_proxy_configured_base_url(),
    );
  }
}