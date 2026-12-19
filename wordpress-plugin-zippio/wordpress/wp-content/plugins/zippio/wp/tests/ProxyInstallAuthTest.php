<?php

declare(strict_types=1);

namespace Zippio\Tests;

use WP_Error;
use Zippio_Proxy_Install_Auth;

/**
 * @covers \Zippio_Proxy_Install_Auth
 */
final class ProxyInstallAuthTest extends TestCase {
  private const INSTALL_SECRET = 'fs-install-secret-for-tests';

  protected function setUp(): void {
    parent::setUp();
    Zippio_Proxy_Install_Auth::reset_test_state();
    zippio_test_reset_fs_stub();
    zippio_test_set_home_url('https://example.com');
  }

  protected function tearDown(): void {
    Zippio_Proxy_Install_Auth::reset_test_state();
    zippio_test_reset_fs_stub();
    parent::tearDown();
  }

  public function test_class_is_registered_in_autoload_map(): void {
    $map = zippio_class_map();

    $this->assertArrayHasKey('Zippio_Proxy_Install_Auth', $map);
    $this->assertSame('class-proxy-install-auth.php', $map['Zippio_Proxy_Install_Auth']);
  }

  public function test_build_canonical_string_matches_proxy_spec(): void {
    $body = '{"handoff":"abc"}';

    $canonical = Zippio_Proxy_Install_Auth::build_canonical_string(
      'POST',
      '/oauth/exchange',
      $body,
      1_700_000_000,
      '12345',
      'https://crm.example',
    );

    $this->assertSame(implode("\n", [
      'POST',
      'oauth/exchange',
      hash('sha256', $body),
      '1700000000',
      '12345',
      'https://crm.example',
    ]), $canonical);
  }

  public function test_sign_canonical_string_uses_install_secret(): void {
    $canonical = "GET\noauth/connect\n".hash('sha256', '')."\n1700000000\n99\nhttps://crm.example";

    $this->assertSame(
      hash_hmac('sha256', $canonical, self::INSTALL_SECRET),
      Zippio_Proxy_Install_Auth::sign_canonical_string($canonical, self::INSTALL_SECRET),
    );
  }

  public function test_can_authenticate_is_false_when_freemius_is_not_registered(): void {
    $this->assertFalse(Zippio_Proxy_Install_Auth::can_authenticate());
  }

  public function test_can_authenticate_with_freemius_stub_install_credentials(): void {
    if (!defined('ZIPPIO_FS_ID')) {
      define('ZIPPIO_FS_ID', 9001);
    }
    zippio_test_configure_active_license();

    $this->assertTrue(Zippio_Proxy_Install_Auth::can_authenticate());
  }

  public function test_can_authenticate_is_false_without_install_secret(): void {
    if (!defined('ZIPPIO_FS_ID')) {
      define('ZIPPIO_FS_ID', 9001);
    }
    $stub = zippio_test_configure_active_license();
    $stub->install_secret_key = '';

    $this->assertFalse(Zippio_Proxy_Install_Auth::can_authenticate());
  }

  public function test_build_request_headers_for_active_license(): void {
    if (!defined('ZIPPIO_FS_ID')) {
      define('ZIPPIO_FS_ID', 9001);
    }
    zippio_test_configure_active_license();
    $raw_body = '{"handoff":"handoff-code"}';
    $timestamp = 1_700_000_100;

    $headers = Zippio_Proxy_Install_Auth::build_request_headers(
      'POST',
      '/oauth/exchange',
      $raw_body,
      $timestamp,
    );

    $this->assertIsArray($headers);
    $this->assertSame('9001', $headers['X-Zippio-Product-Id']);
    $this->assertSame('12345', $headers['X-Zippio-Install-Id']);
    $this->assertSame('a1b2c3d4e5f6789012345678abcdef01', $headers['X-Zippio-Install-Uid']);
    $this->assertSame('https://example.com', $headers['X-Zippio-Site-Url']);
    $this->assertSame((string) $timestamp, $headers['X-Zippio-Timestamp']);

    $canonical = Zippio_Proxy_Install_Auth::build_canonical_string(
      'POST',
      '/oauth/exchange',
      $raw_body,
      $timestamp,
      '12345',
      'https://example.com',
    );
    $expected_signature = Zippio_Proxy_Install_Auth::sign_canonical_string(
      $canonical,
      self::INSTALL_SECRET,
    );
    $this->assertSame($expected_signature, $headers['X-Zippio-Signature']);
  }

}
