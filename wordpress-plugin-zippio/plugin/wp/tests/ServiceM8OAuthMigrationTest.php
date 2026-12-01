<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_ServiceM8_OAuth_Migration;
use Zippio_ServiceM8_OAuth_Tokens;

/**
 * @covers \Zippio_ServiceM8_OAuth_Migration
 */
final class ServiceM8OAuthMigrationTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();
    zippio_test_reset_options();
    zippio_test_reset_fs_stub();
    zippio_test_configure_active_license();
  }

  protected function tearDown(): void {
    zippio_test_reset_options();
    zippio_test_reset_fs_stub();
    parent::tearDown();
  }

  public function test_has_legacy_api_key_detects_encrypted_stored_key(): void {
    zippio_test_set_option('zippio_servicem8_settings', [
      'api_key' => \Zippio_Secrets::encrypt('legacy-key'),
    ]);

    $this->assertTrue(Zippio_ServiceM8_OAuth_Migration::has_legacy_api_key());
  }

  public function test_has_legacy_api_key_returns_false_when_option_empty(): void {
    zippio_test_set_option('zippio_servicem8_settings', []);

    $this->assertFalse(Zippio_ServiceM8_OAuth_Migration::has_legacy_api_key());
  }

  public function test_clear_legacy_api_key_removes_api_key_from_settings(): void {
    zippio_test_set_option('zippio_servicem8_settings', [
      'api_key' => \Zippio_Secrets::encrypt('legacy-key'),
    ]);

    $this->assertTrue(Zippio_ServiceM8_OAuth_Migration::clear_legacy_api_key());

    $settings = get_option('zippio_servicem8_settings');
    $this->assertIsArray($settings);
    $this->assertArrayNotHasKey('api_key', $settings);
  }

  public function test_needs_migration_notice_when_legacy_key_and_not_connected(): void {
    zippio_test_set_option('zippio_servicem8_settings', [
      'api_key' => \Zippio_Secrets::encrypt('legacy-key'),
    ]);

    $this->assertTrue(Zippio_ServiceM8_OAuth_Migration::needs_migration_notice());
  }

  public function test_needs_migration_notice_hidden_when_oauth_connected(): void {
    zippio_test_set_option('zippio_servicem8_settings', [
      'api_key' => \Zippio_Secrets::encrypt('legacy-key'),
    ]);
    $tokens = new Zippio_ServiceM8_OAuth_Tokens();
    $tokens->store_tokens([
      'access_token' => 'access',
      'refresh_token' => 'refresh',
      'expires_at' => time() + 3600,
      'scope' => 'read_staff',
    ]);

    $this->assertFalse(Zippio_ServiceM8_OAuth_Migration::needs_migration_notice());
  }
}
