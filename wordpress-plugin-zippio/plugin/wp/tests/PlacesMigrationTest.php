<?php

declare(strict_types=1);

namespace Zippio\Tests;

require_once dirname(__DIR__).'/includes/class-db-schema.php';
require_once dirname(__DIR__).'/includes/class-db-upgrader.php';

use Zippio_Places_Migration;

/**
 * @covers \Zippio_Places_Migration
 */
final class PlacesMigrationTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();
    zippio_test_reset_options();
  }

  protected function tearDown(): void {
    zippio_test_reset_options();
    parent::tearDown();
  }

  public function test_has_legacy_api_key_detects_encrypted_stored_key(): void {
    zippio_test_set_option('zippio_places_settings', [
      'enabled' => true,
      'country' => 'AU',
      'api_key' => \Zippio_Secrets::encrypt('legacy-key'),
    ]);

    $this->assertTrue(Zippio_Places_Migration::has_legacy_api_key());
  }

  public function test_has_legacy_api_key_returns_false_when_option_empty(): void {
    zippio_test_set_option('zippio_places_settings', [
      'enabled' => true,
      'country' => 'AU',
    ]);

    $this->assertFalse(Zippio_Places_Migration::has_legacy_api_key());
  }

  public function test_has_legacy_api_key_detects_blank_api_key_field(): void {
    zippio_test_set_option('zippio_places_settings', [
      'enabled' => true,
      'country' => 'AU',
      'api_key' => '',
    ]);

    $this->assertTrue(Zippio_Places_Migration::has_legacy_api_key());
  }

  public function test_clear_legacy_api_key_removes_api_key_and_preserves_other_settings(): void {
    zippio_test_set_option('zippio_places_settings', [
      'enabled' => true,
      'country' => 'NZ',
      'api_key' => \Zippio_Secrets::encrypt('legacy-key'),
    ]);

    $this->assertTrue(Zippio_Places_Migration::clear_legacy_api_key());

    $settings = get_option('zippio_places_settings');
    $this->assertIsArray($settings);
    $this->assertArrayNotHasKey('api_key', $settings);
    $this->assertTrue($settings['enabled']);
    $this->assertSame('NZ', $settings['country']);
  }

  public function test_clear_legacy_api_key_is_idempotent(): void {
    zippio_test_set_option('zippio_places_settings', [
      'enabled' => false,
      'country' => 'US',
      'api_key' => \Zippio_Secrets::encrypt('legacy-key'),
    ]);

    $this->assertTrue(Zippio_Places_Migration::clear_legacy_api_key());
    $this->assertTrue(Zippio_Places_Migration::clear_legacy_api_key());

    $settings = get_option('zippio_places_settings');
    $this->assertIsArray($settings);
    $this->assertArrayNotHasKey('api_key', $settings);
    $this->assertFalse($settings['enabled']);
    $this->assertSame('US', $settings['country']);
  }

  public function test_maybe_migrate_strips_legacy_api_key(): void {
    zippio_test_set_option('zippio_places_settings', [
      'enabled' => true,
      'country' => 'AU',
      'api_key' => \Zippio_Secrets::encrypt('legacy-key'),
    ]);

    Zippio_Places_Migration::maybe_migrate();

    $settings = get_option('zippio_places_settings');
    $this->assertIsArray($settings);
    $this->assertArrayNotHasKey('api_key', $settings);
    $this->assertTrue($settings['enabled']);
    $this->assertSame('AU', $settings['country']);
  }

  public function test_maybe_migrate_is_noop_when_no_legacy_key(): void {
    zippio_test_set_option('zippio_places_settings', [
      'enabled' => true,
      'country' => 'AU',
    ]);

    Zippio_Places_Migration::maybe_migrate();

    $settings = get_option('zippio_places_settings');
    $this->assertIsArray($settings);
    $this->assertArrayNotHasKey('api_key', $settings);
    $this->assertTrue($settings['enabled']);
    $this->assertSame('AU', $settings['country']);
  }

  public function test_migrate_option_name_moves_legacy_option_and_strips_api_key(): void {
    zippio_test_set_option('zippio_google_places_settings', [
      'enabled' => true,
      'country' => 'AU',
      'api_key' => \Zippio_Secrets::encrypt('legacy-key'),
    ]);

    $this->assertTrue(Zippio_Places_Migration::migrate_option_name());

    $settings = get_option('zippio_places_settings');
    $this->assertIsArray($settings);
    $this->assertArrayNotHasKey('api_key', $settings);
    $this->assertTrue($settings['enabled']);
    $this->assertSame('AU', $settings['country']);
    $this->assertFalse(get_option('zippio_google_places_settings', false));
  }

  public function test_db_upgrader_maybe_upgrade_runs_places_migration(): void {
    if (!defined('ZIPPIO_PLUGIN_DIR')) {
      define('ZIPPIO_PLUGIN_DIR', dirname(__DIR__).'/');
    }

    zippio_test_reset_wpdb();
    zippio_test_reset_dbdelta();
    zippio_test_set_option(
      \Zippio_DB_Schema::DB_VERSION_OPTION,
      \Zippio_DB_Schema::CURRENT_VERSION,
    );
    zippio_test_set_option('zippio_places_settings', [
      'enabled' => true,
      'country' => 'AU',
      'api_key' => \Zippio_Secrets::encrypt('legacy-key'),
    ]);

    \Zippio_DB_Upgrader::maybe_upgrade();

    $settings = get_option('zippio_places_settings');
    $this->assertIsArray($settings);
    $this->assertArrayNotHasKey('api_key', $settings);
  }
}
