<?php

declare(strict_types=1);

namespace Zippio\Tests;

/**
 * @covers ::zippio_theme_zia_proxy_configured_base_url
 * @covers ::zippio_theme_zia_browser_proxy_base_url
 */
final class ThemeZiaProxyResolutionTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();

    $theme_zia = dirname(__DIR__, 4).'/themes/zippio/inc/zia-widget.php';
    require_once $theme_zia;
  }

  protected function tearDown(): void {
    putenv('WORDPRESS_ENV');
    putenv('ZIPPIO_DEV_ASSETS');
    putenv('ZIPPIO_ZIA_PROXY_BASE_URL');
    putenv('ZIPPIO_PLACES_PROXY_URL');

    parent::tearDown();
  }

  public function test_configured_base_url_uses_zia_constant_when_baked_in_plugin(): void {
    if (!defined('ZIPPIO_ZIA_PROXY_BASE_URL')) {
      define('ZIPPIO_ZIA_PROXY_BASE_URL', 'https://api.example.com/api/external/proxy/zia');
    }

    putenv('WORDPRESS_ENV=production');
    putenv('ZIPPIO_ZIA_PROXY_BASE_URL');
    putenv('ZIPPIO_PLACES_PROXY_URL');

    $this->assertSame(
      'https://api.example.com/api/external/proxy/zia',
      zippio_theme_zia_proxy_configured_base_url(),
    );
  }

  public function test_browser_base_url_does_not_rewrite_docker_hostname_in_production(): void {
    putenv('WORDPRESS_ENV=production');
    putenv('ZIPPIO_DEV_ASSETS=false');

    $configured = 'http://zippio-proxy-api/api/external/proxy/zia';
    $this->assertSame($configured, zippio_theme_zia_browser_proxy_base_url($configured));
  }

  public function test_browser_base_url_rewrites_docker_hostname_for_local_dev(): void {
    putenv('WORDPRESS_ENV=development');

    $configured = 'http://zippio-proxy-api/api/external/proxy/zia';
    $this->assertSame(
      'http://api.localhost:8200/api/external/proxy/zia',
      zippio_theme_zia_browser_proxy_base_url($configured),
    );
  }

  public function test_configured_base_url_uses_docker_default_in_development(): void {
    if (defined('ZIPPIO_ZIA_PROXY_BASE_URL') && ZIPPIO_ZIA_PROXY_BASE_URL !== '') {
      $this->markTestSkipped('ZIPPIO_ZIA_PROXY_BASE_URL is already defined in this process.');
    }

    if (defined('ZIPPIO_PLACES_PROXY_URL') && ZIPPIO_PLACES_PROXY_URL !== '') {
      $this->markTestSkipped('ZIPPIO_PLACES_PROXY_URL is already defined in this process.');
    }

    putenv('WORDPRESS_ENV=development');
    putenv('ZIPPIO_ZIA_PROXY_BASE_URL');
    putenv('ZIPPIO_PLACES_PROXY_URL');

    $this->assertSame(
      'http://zippio-proxy-api/api/external/proxy/zia',
      zippio_theme_zia_proxy_configured_base_url(),
    );
  }
}