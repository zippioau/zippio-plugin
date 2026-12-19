<?php

declare(strict_types=1);

namespace Zippio\Tests;

/**
 * @covers \Zippio_Submission_Delivery_Admin_Notices::display_submission_delivery_notices
 * @covers ::zippio_render_submission_delivery_notice
 * @covers ::zippio_submission_dead_letter_count
 */
final class SubmissionDeliveryAdminNoticesTest extends TestCase {
  private \Zippio_Submission_Delivery_Admin_Notices $notices;

  protected function setUp(): void {
    parent::setUp();

    if (!defined('ZIPPIO_PLUGIN_DIR')) {
      define('ZIPPIO_PLUGIN_DIR', dirname(__DIR__).'/');
    }

    require_once dirname(__DIR__).'/includes/class-submission-delivery-admin-notices.php';

    zippio_test_reset_submission_jobs();
    zippio_test_reset_fs_stub();
    zippio_test_configure_active_license();
    $GLOBALS['zippio_test_current_user_can'] = true;
    $_GET = [];

    $this->notices = new \Zippio_Submission_Delivery_Admin_Notices();
  }

  protected function tearDown(): void {
    zippio_test_reset_submission_jobs();
    zippio_test_reset_fs_stub();
    unset($GLOBALS['zippio_test_current_user_can'], $_GET);
    parent::tearDown();
  }

  private function seed_dead_letter_job(string $job_id = 'dead-letter-1'): void {
    zippio_submission_job_repository()->create(
      $job_id,
      \Zippio_Submission_Job_Repository::TYPE_EMAIL_ADMIN,
      1,
      ['data' => [], 'form' => []],
      3,
      gmdate('Y-m-d H:i:s'),
    );
    zippio_submission_job_repository()->update_by_job_id($job_id, [
      'status' => \Zippio_Submission_Job_Repository::STATUS_DEAD_LETTER,
      'last_error' => 'smtp failed',
    ]);
  }

  private function capture_notice_output(): string {
    ob_start();
    $this->notices->display_submission_delivery_notices();

    return (string) ob_get_clean();
  }

  public function test_notice_hidden_without_dead_letter_jobs(): void {
    $_GET['page'] = 'zippio-forms';

    $this->assertSame(0, zippio_submission_dead_letter_count());
    $this->assertSame('', $this->capture_notice_output());
  }

  public function test_notice_shows_on_zippio_pages_with_failures_link(): void {
    $this->seed_dead_letter_job();
    $_GET['page'] = 'zippio-forms';

    $output = $this->capture_notice_output();

    $this->assertSame(1, zippio_submission_dead_letter_count());
    $this->assertStringContainsString('notice-error', $output);
    $this->assertStringContainsString('could not be delivered', $output);
    $this->assertStringContainsString('Review failed deliveries', $output);
    $this->assertStringContainsString('page=zippio-delivery-failures', $output);
  }

  public function test_notice_skips_without_manage_options(): void {
    $this->seed_dead_letter_job();
    $GLOBALS['zippio_test_current_user_can'] = false;
    $_GET['page'] = 'zippio-forms';

    $this->assertSame('', $this->capture_notice_output());
  }

  public function test_notice_skips_on_inline_plugin_pages(): void {
    $this->seed_dead_letter_job();
    $_GET['page'] = \Zippio_Admin_Access::PAGE_DELIVERY_FAILURES;

    $this->assertSame('', $this->capture_notice_output());
  }

  public function test_inline_render_outputs_notice(): void {
    $this->seed_dead_letter_job();

    ob_start();
    zippio_render_submission_delivery_notice();
    $output = (string) ob_get_clean();

    $this->assertStringContainsString('Review failed deliveries', $output);
    $this->assertStringNotContainsString('smtp failed', $output);
  }
}