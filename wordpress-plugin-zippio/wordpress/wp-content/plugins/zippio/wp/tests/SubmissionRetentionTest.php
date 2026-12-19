<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_Submission_Job_Repository;
use Zippio_Submission_Queue;

/**
 * @covers \Zippio_Submission_Queue
 * @covers \Zippio_Submission_Job_Repository
 */
final class SubmissionRetentionTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();
    zippio_test_reset_wpdb();
    zippio_test_reset_options();
    zippio_test_reset_filters();
    zippio_test_reset_submission_jobs();
    $this->remove_temp_upload_tree();
  }

  protected function tearDown(): void {
    $this->remove_temp_upload_tree();
    zippio_test_reset_filters();
    zippio_test_reset_submission_jobs();
    parent::tearDown();
  }

  public function test_purge_keeps_recent_sent_row_and_upload_directory(): void {
    $dir = zippio_create_submission_upload_dir();
    $this->assertNotSame('', $dir);
    touch($dir.'/file.txt');

    zippio_test_seed_submission_job([
      'job_id' => 'fresh-sent',
      'status' => Zippio_Submission_Job_Repository::STATUS_SENT,
      'payload' => wp_json_encode(['data' => ['submission_upload_dir' => $dir]]),
      'updated_at' => gmdate('Y-m-d H:i:s'),
    ]);

    $deleted = Zippio_Submission_Queue::purge_expired_submission_jobs();

    $this->assertSame(0, $deleted);
    $this->assertCount(1, zippio_test_get_submission_jobs());
    $this->assertDirectoryExists($dir);
  }

  public function test_purge_removes_expired_sent_and_dead_letter_rows_and_upload_directory(): void {
    $sent_dir = zippio_create_submission_upload_dir();
    $dead_dir = zippio_create_submission_upload_dir();
    touch($sent_dir.'/sent.txt');
    touch($dead_dir.'/dead.txt');
    $old_updated_at = gmdate('Y-m-d H:i:s', time() - (31 * DAY_IN_SECONDS));

    zippio_test_seed_submission_job([
      'job_id' => 'old-sent',
      'status' => Zippio_Submission_Job_Repository::STATUS_SENT,
      'payload' => wp_json_encode(['data' => ['submission_upload_dir' => $sent_dir]]),
      'updated_at' => $old_updated_at,
    ]);
    zippio_test_seed_submission_job([
      'job_id' => 'old-dead',
      'status' => Zippio_Submission_Job_Repository::STATUS_DEAD_LETTER,
      'payload' => wp_json_encode(['data' => ['submission_upload_dir' => $dead_dir]]),
      'updated_at' => $old_updated_at,
    ]);

    $deleted = Zippio_Submission_Queue::purge_expired_submission_jobs();

    $this->assertSame(2, $deleted);
    $this->assertSame([], zippio_test_get_submission_jobs());
    $this->assertDirectoryDoesNotExist($sent_dir);
    $this->assertDirectoryDoesNotExist($dead_dir);
  }

  public function test_purge_leaves_expired_pending_and_failed_rows(): void {
    $pending_dir = zippio_create_submission_upload_dir();
    $failed_dir = zippio_create_submission_upload_dir();
    touch($pending_dir.'/pending.txt');
    touch($failed_dir.'/failed.txt');
    $old_updated_at = gmdate('Y-m-d H:i:s', time() - (31 * DAY_IN_SECONDS));

    zippio_test_seed_submission_job([
      'job_id' => 'old-pending',
      'status' => Zippio_Submission_Job_Repository::STATUS_PENDING,
      'payload' => wp_json_encode(['data' => ['submission_upload_dir' => $pending_dir]]),
      'updated_at' => $old_updated_at,
    ]);
    zippio_test_seed_submission_job([
      'job_id' => 'old-failed',
      'status' => Zippio_Submission_Job_Repository::STATUS_FAILED,
      'payload' => wp_json_encode(['data' => ['submission_upload_dir' => $failed_dir]]),
      'updated_at' => $old_updated_at,
    ]);

    $deleted = Zippio_Submission_Queue::purge_expired_submission_jobs();

    $this->assertSame(0, $deleted);
    $this->assertCount(2, zippio_test_get_submission_jobs());
    $this->assertDirectoryExists($pending_dir);
    $this->assertDirectoryExists($failed_dir);
  }

  public function test_purge_with_retention_filter_zero_skips_deletes(): void {
    $dir = zippio_create_submission_upload_dir();
    touch($dir.'/file.txt');
    $old_updated_at = gmdate('Y-m-d H:i:s', time() - (31 * DAY_IN_SECONDS));

    zippio_test_seed_submission_job([
      'job_id' => 'old-sent',
      'status' => Zippio_Submission_Job_Repository::STATUS_SENT,
      'payload' => wp_json_encode(['data' => ['submission_upload_dir' => $dir]]),
      'updated_at' => $old_updated_at,
    ]);

    add_filter(
      'zippio_submission_retention_days',
      static fn(): int => 0,
      10,
      0,
    );

    $deleted = Zippio_Submission_Queue::purge_expired_submission_jobs();

    $this->assertSame(0, $deleted);
    $this->assertCount(1, zippio_test_get_submission_jobs());
    $this->assertDirectoryExists($dir);
  }

  public function test_register_schedules_daily_retention_purge_cron(): void {
    zippio_test_reset_scheduled_events();

    Zippio_Submission_Queue::register();

    $purge_events = array_values(array_filter(
      zippio_test_get_scheduled_events(),
      static fn (array $event): bool => $event['hook'] === Zippio_Submission_Queue::RETENTION_CRON_HOOK,
    ));

    $this->assertCount(1, $purge_events);
    $this->assertSame('daily', $purge_events[0]['recurrence']);
  }

  public function test_retention_cron_hook_runs_purge(): void {
    $dir = zippio_create_submission_upload_dir();
    $old_updated_at = gmdate('Y-m-d H:i:s', time() - (31 * DAY_IN_SECONDS));

    zippio_test_seed_submission_job([
      'job_id' => 'old-sent',
      'status' => Zippio_Submission_Job_Repository::STATUS_SENT,
      'payload' => wp_json_encode(['data' => ['submission_upload_dir' => $dir]]),
      'updated_at' => $old_updated_at,
    ]);

    Zippio_Submission_Queue::register();
    do_action(Zippio_Submission_Queue::RETENTION_CRON_HOOK);

    $this->assertSame([], zippio_test_get_submission_jobs());
    $this->assertDirectoryDoesNotExist($dir);
  }

  /**
   * @runInSeparateProcess
   * @preserveGlobalState disabled
   */
  public function test_deactivate_unschedules_retention_purge_cron(): void {
    if (!class_exists('Zippio', false)) {
      require_once dirname(__DIR__).'/zippio.php';
    }

    zippio_test_reset_scheduled_events();
    zippio_schedule_submission_retention_purge_cron();
    $this->assertNotFalse(wp_next_scheduled(Zippio_Submission_Queue::RETENTION_CRON_HOOK));

    $plugin = new \Zippio();
    $plugin->deactivate();

    $this->assertFalse(wp_next_scheduled(Zippio_Submission_Queue::RETENTION_CRON_HOOK));
  }

  public function test_purge_keeps_shared_upload_directory_when_another_job_references_it(): void {
    $shared_dir = zippio_create_submission_upload_dir();
    touch($shared_dir.'/shared.txt');
    $old_updated_at = gmdate('Y-m-d H:i:s', time() - (31 * DAY_IN_SECONDS));
    $payload = wp_json_encode(['data' => ['submission_upload_dir' => $shared_dir]]);

    zippio_test_seed_submission_job([
      'job_id' => 'old-sent',
      'status' => Zippio_Submission_Job_Repository::STATUS_SENT,
      'payload' => $payload,
      'updated_at' => $old_updated_at,
    ]);
    zippio_test_seed_submission_job([
      'job_id' => 'pending-shared',
      'status' => Zippio_Submission_Job_Repository::STATUS_PENDING,
      'payload' => $payload,
      'updated_at' => gmdate('Y-m-d H:i:s'),
    ]);

    $deleted = Zippio_Submission_Queue::purge_expired_submission_jobs();

    $this->assertSame(1, $deleted);
    $this->assertCount(1, zippio_test_get_submission_jobs());
    $this->assertSame('pending-shared', zippio_test_get_submission_jobs()[0]['job_id'] ?? '');
    $this->assertDirectoryExists($shared_dir);
  }

  private function remove_temp_upload_tree(): void {
    $upload = wp_upload_dir();
    $base_dir = trailingslashit($upload['basedir']).'zippio-temp';
    $this->remove_directory_tree($base_dir);
  }

  private function remove_directory_tree(string $dir): void {
    if (!is_dir($dir)) {
      return;
    }

    $items = scandir($dir);
    if (!is_array($items)) {
      return;
    }

    foreach ($items as $item) {
      if ($item === '.' || $item === '..') {
        continue;
      }

      $path = $dir.'/'.$item;
      if (is_dir($path)) {
        $this->remove_directory_tree($path);
        continue;
      }

      unlink($path);
    }

    rmdir($dir);
  }
}