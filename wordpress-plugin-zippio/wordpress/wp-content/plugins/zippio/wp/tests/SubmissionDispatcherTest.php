<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_Submission_Dispatcher;
use Zippio_Submission_Job_Repository;
use WP_Error;

/**
 * @covers \Zippio_Submission_Dispatcher
 */
final class SubmissionDispatcherTest extends TestCase {
  private Zippio_Submission_Job_Repository $repository;

  protected function setUp(): void {
    parent::setUp();
    zippio_test_reset_remote_post();
    zippio_test_reset_filters();
    zippio_test_reset_submission_jobs();
    zippio_test_reset_actions();
    zippio_test_reset_spawn_cron_calls();
    zippio_test_reset_scheduled_events();
    $_SERVER['SERVER_PORT'] = 443;
    $this->repository = new Zippio_Submission_Job_Repository();
  }

  protected function tearDown(): void {
    zippio_test_reset_remote_post();
    zippio_test_reset_filters();
    zippio_test_reset_submission_jobs();
    zippio_test_reset_actions();
    zippio_test_reset_spawn_cron_calls();
    zippio_test_reset_scheduled_events();
    zippio_test_reset_home_url();
    unset($_SERVER['SERVER_PORT']);
    parent::tearDown();
  }

  public function test_dispatch_uses_non_blocking_remote_post(): void {
    $job_id = 'job-dispatch-1';
    $created_at = 1_700_000_000;

    Zippio_Submission_Dispatcher::dispatch($job_id, $created_at);

    $request = zippio_test_get_last_remote_post();
    $this->assertNotNull($request);
    $this->assertSame(admin_url('admin-ajax.php'), $request['url']);
    $this->assertFalse($request['args']['blocking']);
    $this->assertSame(2, $request['args']['timeout']);
    $this->assertFalse($request['args']['sslverify']);
    $this->assertSame('zippio_process_submission', $request['args']['body']['action']);
    $this->assertSame($job_id, $request['args']['body']['job_id']);
    $this->assertSame(
      zippio_submission_async_token($job_id, $created_at),
      $request['args']['body']['token'],
    );
  }

  public function test_dispatch_url_filter_can_override_loopback_target(): void {
    add_filter(
      'zippio_submission_dispatch_url',
      static fn(string $url): string => 'https://proxy.example/internal/ajax',
      10,
      1,
    );

    Zippio_Submission_Dispatcher::dispatch('job-proxy', 1_700_000_001);

    $request = zippio_test_get_last_remote_post();
    $this->assertNotNull($request);
    $this->assertSame('https://proxy.example/internal/ajax', $request['url']);
  }

  public function test_dispatch_failure_does_not_throw_and_leaves_job_pending(): void {
    $job_id = 'job-dispatch-fail';
    $created_at = 1_700_000_002;

    $this->repository->create(
      $job_id,
      Zippio_Submission_Job_Repository::TYPE_SERVICEM8,
      1,
      ['name' => 'Test'],
      3,
      '2026-08-24 10:00:00',
    );

    zippio_test_set_remote_post_error(new WP_Error('http_request_failed', 'Connection refused'));

    Zippio_Submission_Dispatcher::dispatch($job_id, $created_at);

    $job = $this->repository->find_by_job_id($job_id);
    $this->assertNotNull($job);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_PENDING, $job['status']);
  }

  public function test_dispatch_success_leaves_job_pending(): void {
    $job_id = 'job-dispatch-success';
    $created_at = 1_700_000_003;

    $this->repository->create(
      $job_id,
      Zippio_Submission_Job_Repository::TYPE_EMAIL_ADMIN,
      1,
      ['data' => ['name' => 'Test'], 'form' => [], 'created_at' => $created_at],
      3,
      '2026-08-24 10:00:00',
    );

    Zippio_Submission_Dispatcher::dispatch($job_id, $created_at);

    $job = $this->repository->find_by_job_id($job_id);
    $this->assertNotNull($job);
    $this->assertSame(Zippio_Submission_Job_Repository::STATUS_PENDING, $job['status']);
  }

  public function test_dispatch_url_filter_receives_job_id_and_created_at(): void {
    $job_id = 'job-filter-args';
    $created_at = 1_700_000_004;
    $received = [];

    add_filter(
      'zippio_submission_dispatch_url',
      static function (string $url, string $filtered_job_id, int $filtered_created_at) use (&$received): string {
        $received = [
          'url' => $url,
          'job_id' => $filtered_job_id,
          'created_at' => $filtered_created_at,
        ];

        return $url;
      },
      10,
      3,
    );

    Zippio_Submission_Dispatcher::dispatch($job_id, $created_at);

    $this->assertSame([
      'url' => admin_url('admin-ajax.php'),
      'job_id' => $job_id,
      'created_at' => $created_at,
    ], $received);
  }

  public function test_dispatch_respects_https_local_ssl_verify_filter(): void {
    add_filter(
      'https_local_ssl_verify',
      static fn(): bool => true,
      10,
      0,
    );

    Zippio_Submission_Dispatcher::dispatch('job-sslverify', 1_700_000_005);

    $request = zippio_test_get_last_remote_post();
    $this->assertNotNull($request);
    $this->assertTrue($request['args']['sslverify']);
  }

  public function test_dispatch_rewrites_localhost_public_port_to_internal_loopback(): void {
    zippio_test_set_home_url('http://localhost:8000');
    $_SERVER['SERVER_PORT'] = 80;

    Zippio_Submission_Dispatcher::dispatch('job-loopback', 1_700_000_006);

    $request = zippio_test_get_last_remote_post();
    $this->assertNotNull($request);
    $this->assertSame('http://127.0.0.1/wp-admin/admin-ajax.php', $request['url']);
    $this->assertSame('localhost:8000', $request['args']['headers']['Host'] ?? null);
  }
}
