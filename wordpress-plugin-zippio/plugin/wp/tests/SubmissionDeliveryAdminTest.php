<?php

declare(strict_types=1);

namespace Zippio\Tests;

/**
 * @covers \Zippio_Submission_Delivery_Admin
 * @covers \Zippio_Submission_Job_Repository::find_by_visitor_email
 */
final class SubmissionDeliveryAdminTest extends TestCase {
  private \Zippio_Submission_Delivery_Admin $admin;

  protected function setUp(): void {
    parent::setUp();

    if (!defined('ZIPPIO_PLUGIN_DIR')) {
      define('ZIPPIO_PLUGIN_DIR', dirname(__DIR__).'/');
    }

    require_once dirname(__DIR__).'/includes/class-admin-access.php';
    require_once dirname(__DIR__).'/includes/class-submission-delivery-admin.php';

    zippio_test_reset_submission_jobs();
    zippio_test_reset_wp_die();
    $_POST = [];
    $GLOBALS['zippio_test_current_user_can'] = true;
    $GLOBALS['zippio_test_verify_nonce'] = true;

    $this->admin = new \Zippio_Submission_Delivery_Admin();
  }

  protected function tearDown(): void {
    zippio_test_reset_submission_jobs();
    zippio_test_reset_wp_die();
    unset(
      $GLOBALS['zippio_test_current_user_can'],
      $GLOBALS['zippio_test_verify_nonce'],
      $GLOBALS['zippio_test_capture_download'],
      $GLOBALS['zippio_test_last_download'],
    );
    $_POST = [];
    parent::tearDown();
  }

  private function seed_job_with_visitor_email(string $job_id, string $email): void {
    zippio_test_seed_submission_job([
      'job_id' => $job_id,
      'status' => \Zippio_Submission_Job_Repository::STATUS_SENT,
      'payload' => wp_json_encode([
        'data' => ['email' => $email, 'name' => 'Visitor'],
        'form' => ['email' => ['to' => 'admin@example.com']],
      ]),
    ]);
  }

  public function test_delete_rejects_users_without_manage_options(): void {
    $this->seed_job_with_visitor_email('keep-me', 'visitor@example.com');
    $GLOBALS['zippio_test_current_user_can'] = false;
    $_POST = [
      'email' => 'visitor@example.com',
      '_wpnonce' => 'test',
    ];

    try {
      $this->admin->handle_delete_submissions_by_email();
      $this->fail('Expected wp_die for missing capability.');
    } catch (\RuntimeException $exception) {
      $this->assertStringContainsString('You do not have sufficient permissions', $exception->getMessage());
    }

    $this->assertCount(1, zippio_test_get_submission_jobs());
  }

  public function test_delete_rejects_invalid_nonce(): void {
    $this->seed_job_with_visitor_email('keep-me', 'visitor@example.com');
    $GLOBALS['zippio_test_verify_nonce'] = false;
    $_POST = [
      'email' => 'visitor@example.com',
      '_wpnonce' => 'bad',
    ];

    try {
      $this->admin->handle_delete_submissions_by_email();
      $this->fail('Expected wp_die for bad nonce.');
    } catch (\RuntimeException $exception) {
      $this->assertStringContainsString('Security check failed', $exception->getMessage());
    }

    $this->assertCount(1, zippio_test_get_submission_jobs());
  }

  public function test_delete_rejects_blank_email(): void {
    $this->seed_job_with_visitor_email('keep-me', 'visitor@example.com');
    $_POST = [
      'email' => 'not-an-email',
      '_wpnonce' => 'test',
    ];

    try {
      $this->admin->handle_delete_submissions_by_email();
      $this->fail('Expected wp_die for invalid email.');
    } catch (\RuntimeException $exception) {
      $this->assertStringContainsString('valid email', $exception->getMessage());
    }

    $this->assertCount(1, zippio_test_get_submission_jobs());
  }

  public function test_delete_removes_matching_jobs_and_leaves_other_emails(): void {
    $this->seed_job_with_visitor_email('match-a', 'visitor@example.com');
    $this->seed_job_with_visitor_email('match-b', 'VISITOR@example.com');
    $this->seed_job_with_visitor_email('other', 'someone-else@example.com');
    $_POST = [
      'email' => 'visitor@example.com',
      '_wpnonce' => 'test',
    ];

    try {
      $this->admin->handle_delete_submissions_by_email();
      $this->fail('Expected redirect.');
    } catch (\RuntimeException $exception) {
      $this->assertStringContainsString('wp_redirect', $exception->getMessage());
      $this->assertStringContainsString('deleted=2', $exception->getMessage());
    }

    $remaining = zippio_test_get_submission_jobs();
    $this->assertCount(1, $remaining);
    $this->assertSame('other', $remaining[0]['job_id'] ?? '');
  }

  public function test_export_captures_download_without_deleting_rows(): void {
    $this->seed_job_with_visitor_email('export-me', 'visitor@example.com');
    $GLOBALS['zippio_test_capture_download'] = true;
    $_POST = [
      'email' => 'visitor@example.com',
      '_wpnonce' => 'test',
    ];

    try {
      $this->admin->handle_export_submissions_by_email();
      $this->fail('Expected download capture exception.');
    } catch (\RuntimeException $exception) {
      $this->assertSame('zippio_test_download_capture', $exception->getMessage());
    }

    $download = $GLOBALS['zippio_test_last_download'] ?? null;
    $this->assertIsArray($download);
    $this->assertSame('zippio-submissions-visitor@example.com.json', $download['filename']);
    $this->assertStringContainsString('export-me', (string) ($download['body'] ?? ''));
    $this->assertCount(1, zippio_test_get_submission_jobs());
  }

  public function test_export_empty_match_downloads_empty_array(): void {
    $GLOBALS['zippio_test_capture_download'] = true;
    $_POST = [
      'email' => 'missing@example.com',
      '_wpnonce' => 'test',
    ];

    try {
      $this->admin->handle_export_submissions_by_email();
      $this->fail('Expected download capture exception.');
    } catch (\RuntimeException $exception) {
      $this->assertSame('zippio_test_download_capture', $exception->getMessage());
    }

    $this->assertSame('[]', $GLOBALS['zippio_test_last_download']['body'] ?? '');
  }

  public function test_delete_and_export_use_distinct_nonce_actions(): void {
    $this->assertNotSame(
      \Zippio_Submission_Delivery_Admin::ADMIN_POST_DELETE_BY_EMAIL,
      \Zippio_Submission_Delivery_Admin::ADMIN_POST_EXPORT_BY_EMAIL,
    );
  }
}