<?php

declare(strict_types=1);

namespace Zippio\Tests;

require_once dirname(__DIR__).'/includes/class-db-schema.php';
require_once dirname(__DIR__).'/includes/class-form-appearance.php';
require_once dirname(__DIR__).'/includes/class-db-upgrader.php';

/**
 * Database version checks and idempotent upgrade runner.
 *
 * @covers \Zippio_DB_Upgrader
 */
final class DBUpgraderTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();

    if (!defined('ZIPPIO_PLUGIN_DIR')) {
      define('ZIPPIO_PLUGIN_DIR', dirname(__DIR__).'/');
    }

    zippio_test_reset_wpdb();
    zippio_test_reset_options();
    zippio_test_reset_dbdelta();
    zippio_test_reset_actions();
    zippio_test_reset_did_actions();
  }

  public function test_maybe_upgrade_runs_baseline_migration_when_version_missing(): void {
    \Zippio_DB_Upgrader::maybe_upgrade();

    $calls = zippio_test_get_dbdelta_calls();

    $this->assertCount(4, $calls);
    $this->assertSame(
      \Zippio_DB_Schema::CURRENT_VERSION,
      (int) get_option(\Zippio_DB_Schema::DB_VERSION_OPTION),
    );
  }

  public function test_maybe_upgrade_is_idempotent_when_version_is_current(): void {
    zippio_test_set_option(
      \Zippio_DB_Schema::DB_VERSION_OPTION,
      \Zippio_DB_Schema::CURRENT_VERSION,
    );

    \Zippio_DB_Upgrader::maybe_upgrade();

    $this->assertSame([], zippio_test_get_dbdelta_calls());
  }

  public function test_maybe_upgrade_bumps_version_from_zero_to_current(): void {
    zippio_test_set_option(\Zippio_DB_Schema::DB_VERSION_OPTION, 0);

    \Zippio_DB_Upgrader::maybe_upgrade();

    $this->assertSame(
      \Zippio_DB_Schema::CURRENT_VERSION,
      (int) get_option(\Zippio_DB_Schema::DB_VERSION_OPTION),
    );
    $this->assertCount(4, zippio_test_get_dbdelta_calls());
  }

  public function test_register_runs_upgrade_immediately_when_plugins_loaded_fired(): void {
    zippio_test_mark_action_done('plugins_loaded');

    \Zippio_DB_Upgrader::register();

    $this->assertSame(
      \Zippio_DB_Schema::CURRENT_VERSION,
      (int) get_option(\Zippio_DB_Schema::DB_VERSION_OPTION),
    );
    $this->assertCount(4, zippio_test_get_dbdelta_calls());
  }

  public function test_register_defers_upgrade_until_plugins_loaded(): void {
    \Zippio_DB_Upgrader::register();

    $this->assertSame([], zippio_test_get_dbdelta_calls());
    $this->assertFalse(
      isset($GLOBALS['zippio_test_options'][\Zippio_DB_Schema::DB_VERSION_OPTION]),
    );

    do_action('plugins_loaded');

    $this->assertSame(
      \Zippio_DB_Schema::CURRENT_VERSION,
      (int) get_option(\Zippio_DB_Schema::DB_VERSION_OPTION),
    );
    $this->assertCount(4, zippio_test_get_dbdelta_calls());
  }

  public function test_maybe_upgrade_runs_migration_four_when_upgrading_from_version_three(): void {
    zippio_test_set_option(\Zippio_DB_Schema::DB_VERSION_OPTION, 3);

    \Zippio_DB_Upgrader::maybe_upgrade();

    $this->assertSame(
      6,
      (int) get_option(\Zippio_DB_Schema::DB_VERSION_OPTION),
    );
    $this->assertSame([], zippio_test_get_dbdelta_calls());
  }

  public function test_maybe_upgrade_runs_migration_five_when_upgrading_from_version_four(): void {
    zippio_test_set_option(\Zippio_DB_Schema::DB_VERSION_OPTION, 4);

    \Zippio_DB_Upgrader::maybe_upgrade();

    global $wpdb;

    $this->assertSame(6, (int) get_option(\Zippio_DB_Schema::DB_VERSION_OPTION));
    $this->assertSame([], zippio_test_get_dbdelta_calls());
    $this->assertTrue(
      \Zippio_DB_Schema::table_has_column(
        $wpdb->prefix.'zippio_forms',
        'appearance',
      ),
    );
    $this->assertSame(
      \Zippio_Form_Appearance::get_defaults(),
      get_option(\Zippio_Form_Appearance::OPTION_DEFAULTS),
    );
  }
}
