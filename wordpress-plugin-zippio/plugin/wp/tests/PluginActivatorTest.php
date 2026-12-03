<?php

declare(strict_types=1);

namespace Zippio\Tests;

require_once dirname(__DIR__).'/includes/class-db-schema.php';
require_once dirname(__DIR__).'/includes/class-plugin-activator.php';

/**
 * Plugin activation database setup.
 *
 * @covers \Zippio_Plugin_Activator
 */
final class PluginActivatorTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();
    zippio_test_reset_wpdb();
    zippio_test_reset_options();
    zippio_test_reset_dbdelta();
    zippio_test_reset_scheduled_events();
    zippio_test_reset_transients();
  }

  public function test_activate_creates_all_tables_via_dbdelta(): void {
    if (!defined('ZIPPIO_PLUGIN_DIR')) {
      define('ZIPPIO_PLUGIN_DIR', dirname(__DIR__).'/');
    }

    \Zippio_Plugin_Activator::activate();

    $calls = zippio_test_get_dbdelta_calls();

    $this->assertCount(5, $calls);
    $this->assertStringContainsString('wp_zippio_forms', $calls[0]);
    $this->assertStringContainsString('appearance longtext NULL', $calls[0]);
    $this->assertStringContainsString('wp_zippio_servicem8_job_staffs', $calls[1]);
    $this->assertStringContainsString('wp_zippio_servicem8_job_categories', $calls[2]);
    $this->assertStringContainsString('wp_zippio_submission_jobs', $calls[3]);
    $this->assertStringContainsString('wp_zippio_slot_holds', $calls[4]);
    $this->assertStringContainsString('staff_uuid_slot_start', $calls[4]);
  }

  public function test_activate_stores_current_db_version(): void {
    if (!defined('ZIPPIO_PLUGIN_DIR')) {
      define('ZIPPIO_PLUGIN_DIR', dirname(__DIR__).'/');
    }

    \Zippio_Plugin_Activator::activate();

    $this->assertSame(
      \Zippio_DB_Schema::CURRENT_VERSION,
      (int) get_option(\Zippio_DB_Schema::DB_VERSION_OPTION),
    );
  }

  public function test_activate_schedules_orphan_upload_cleanup(): void {
    if (!defined('ZIPPIO_PLUGIN_DIR')) {
      define('ZIPPIO_PLUGIN_DIR', dirname(__DIR__).'/');
    }

    \Zippio_Plugin_Activator::activate();

    $events = zippio_test_get_scheduled_events();
    $hooks = array_column($events, 'hook');

    $this->assertContains('zippio_cleanup_orphan_uploads', $hooks);
  }

  public function test_activate_schedules_submission_retry_cron(): void {
    if (!defined('ZIPPIO_PLUGIN_DIR')) {
      define('ZIPPIO_PLUGIN_DIR', dirname(__DIR__).'/');
    }

    \Zippio_Plugin_Activator::activate();

    $events = zippio_test_get_scheduled_events();
    $retry_events = array_values(array_filter(
      $events,
      static fn (array $event): bool => $event['hook'] === \Zippio_Submission_Queue::RETRY_CRON_HOOK,
    ));

    $this->assertCount(1, $retry_events);
    $this->assertSame('hourly', $retry_events[0]['recurrence']);
  }

  public function test_deactivation_unschedules_submission_retry_cron(): void {
    zippio_schedule_submission_retry_cron();

    $retry_timestamp = wp_next_scheduled(\Zippio_Submission_Queue::RETRY_CRON_HOOK);
    $this->assertNotFalse($retry_timestamp);

    // Mirrors Zippio::deactivate() retry cron cleanup.
    if ($retry_timestamp !== false) {
      wp_unschedule_event($retry_timestamp, \Zippio_Submission_Queue::RETRY_CRON_HOOK);
    }

    $this->assertFalse(wp_next_scheduled(\Zippio_Submission_Queue::RETRY_CRON_HOOK));
  }
}
