<?php

declare(strict_types=1);

namespace Zippio\Tests;

require_once dirname(__DIR__).'/migrations/006-technical-slug-rename.php';

/**
 * Legacy crm_connect_* → zippio_* database artifact migration.
 *
 * @coversNothing
 */
final class Migration006Test extends TestCase {
  protected function setUp(): void {
    parent::setUp();
    zippio_test_reset_wpdb();
    zippio_test_reset_options();
  }

  public function test_map_legacy_option_name_covers_options_and_transients(): void {
    $this->assertSame(
      'zippio_email_settings',
      zippio_map_legacy_option_name('crm_connect_email_settings'),
    );
    $this->assertSame(
      '_transient_zippio_rl_abc',
      zippio_map_legacy_option_name('_transient_crm_connect_rl_abc'),
    );
    $this->assertSame(
      '_transient_timeout_zippio_rl_abc',
      zippio_map_legacy_option_name('_transient_timeout_crm_connect_rl_abc'),
    );
  }

  public function test_migration_renames_legacy_options_when_zippio_target_missing(): void {
    zippio_test_set_option('crm_connect_email_settings', ['from' => 'legacy']);
    zippio_test_set_option('crm_connect_db_version', 5);

    zippio_migrate_legacy_crm_connect_database_artifacts();

    $this->assertSame(['from' => 'legacy'], get_option('zippio_email_settings'));
    $this->assertSame(5, (int) get_option('zippio_db_version'));
    $this->assertFalse(get_option('crm_connect_email_settings', false));
    $this->assertFalse(get_option('crm_connect_db_version', false));
  }

  public function test_migration_renames_legacy_tables_when_present(): void {
    global $wpdb;

    $legacy = $wpdb->prefix.'crm_connect_forms';
    $target = $wpdb->prefix.'zippio_forms';
    $wpdb->existing_tables[$legacy] = true;

    zippio_migrate_legacy_crm_connect_database_artifacts();

    $this->assertArrayNotHasKey($legacy, $wpdb->existing_tables);
    $this->assertArrayHasKey($target, $wpdb->existing_tables);
  }

  public function test_migration_is_idempotent(): void {
    zippio_test_set_option('crm_connect_email_settings', ['once' => true]);

    zippio_migrate_legacy_crm_connect_database_artifacts();
    zippio_migrate_legacy_crm_connect_database_artifacts();

    $this->assertSame(['once' => true], get_option('zippio_email_settings'));
  }
}
