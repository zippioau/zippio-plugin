<?php

declare(strict_types=1);

namespace Zippio\Tests;

require_once dirname(__DIR__).'/includes/class-db-schema.php';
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

    $this->assertCount(5, $calls);
    $this->assertStringContainsString('wp_zippio_forms', $calls[0]);
    $this->assertStringContainsString('appearance longtext NULL', $calls[0]);
    $this->assertStringContainsString('wp_zippio_servicem8_job_staffs', $calls[1]);
    $this->assertStringContainsString('wp_zippio_servicem8_job_categories', $calls[2]);
    $this->assertStringContainsString('wp_zippio_submission_jobs', $calls[3]);
    $this->assertStringContainsString('wp_zippio_slot_holds', $calls[4]);
    $this->assertStringContainsString('staff_uuid_slot_start', $calls[4]);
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

  public function test_maybe_upgrade_is_noop_when_stored_version_is_greater_than_current(): void {
    zippio_test_set_option(\Zippio_DB_Schema::DB_VERSION_OPTION, 7);

    \Zippio_DB_Upgrader::maybe_upgrade();

    $this->assertSame([], zippio_test_get_dbdelta_calls());
    $this->assertSame(7, (int) get_option(\Zippio_DB_Schema::DB_VERSION_OPTION));
  }

  public function test_maybe_upgrade_bumps_version_from_zero_to_current(): void {
    zippio_test_set_option(\Zippio_DB_Schema::DB_VERSION_OPTION, 0);

    \Zippio_DB_Upgrader::maybe_upgrade();

    $this->assertSame(
      \Zippio_DB_Schema::CURRENT_VERSION,
      (int) get_option(\Zippio_DB_Schema::DB_VERSION_OPTION),
    );
    $this->assertCount(5, zippio_test_get_dbdelta_calls());
  }

  public function test_register_runs_upgrade_immediately_when_plugins_loaded_fired(): void {
    zippio_test_mark_action_done('plugins_loaded');

    \Zippio_DB_Upgrader::register();

    $this->assertSame(
      \Zippio_DB_Schema::CURRENT_VERSION,
      (int) get_option(\Zippio_DB_Schema::DB_VERSION_OPTION),
    );
    $this->assertCount(5, zippio_test_get_dbdelta_calls());
  }

  public function test_versions_to_run_from_zero_to_one(): void {
    $this->assertSame([1], \Zippio_DB_Upgrader::versions_to_run(0, 1));
  }

  public function test_versions_to_run_when_already_at_target(): void {
    $this->assertSame([], \Zippio_DB_Upgrader::versions_to_run(1, 1));
  }

  public function test_versions_to_run_when_target_is_ahead_of_installed(): void {
    $this->assertSame([2], \Zippio_DB_Upgrader::versions_to_run(1, 2));
  }

  public function test_versions_to_run_when_installed_exceeds_target(): void {
    $this->assertSame([], \Zippio_DB_Upgrader::versions_to_run(7, 1));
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
    $this->assertCount(5, zippio_test_get_dbdelta_calls());
  }
}