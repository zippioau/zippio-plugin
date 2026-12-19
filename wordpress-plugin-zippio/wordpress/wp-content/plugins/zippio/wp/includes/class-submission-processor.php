<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * Internal AJAX handler for non-blocking submission job processing.
 */
class Zippio_Submission_Processor {
  public static function register(): void {
    add_action('wp_ajax_zippio_process_submission', [self::class, 'handle_process_submission']);
    add_action('wp_ajax_nopriv_zippio_process_submission', [self::class, 'handle_process_submission']);
  }

  public static function handle_process_submission(): void {
    $job_id = isset($_POST['job_id'])
      ? sanitize_text_field(wp_unslash((string) $_POST['job_id']))
      : '';
    $token = isset($_POST['token'])
      ? sanitize_text_field(wp_unslash((string) $_POST['token']))
      : '';

    if ($job_id === '') {
      self::respond_forbidden();

      return;
    }

    $repository = zippio_submission_job_repository();
    $row = $repository->find_by_job_id($job_id);

    if ($row === null) {
      self::respond_not_found();

      return;
    }

    $status = isset($row['status']) ? (string) $row['status'] : '';
    if (
      $status === Zippio_Submission_Job_Repository::STATUS_SENT
      || $status === Zippio_Submission_Job_Repository::STATUS_DEAD_LETTER
    ) {
      self::respond_success();

      return;
    }

    if (
      $status === Zippio_Submission_Job_Repository::STATUS_FAILED
      && self::is_next_run_at_in_future($row['next_run_at'] ?? null)
    ) {
      self::respond_success();

      return;
    }

    $created_at = self::extract_created_at($row['payload'] ?? null);
    if ($created_at === null || !zippio_submission_verify_async_token($job_id, $created_at, $token)) {
      self::respond_forbidden();

      return;
    }

    Zippio_Submission_Queue::process_job_row($row);
    self::respond_success();
  }

  private static function is_next_run_at_in_future(mixed $next_run_at): bool {
    if (!is_string($next_run_at) || $next_run_at === '') {
      return false;
    }

    return $next_run_at > gmdate('Y-m-d H:i:s');
  }

  private static function extract_created_at(mixed $encoded_payload): ?int {
    if (!is_string($encoded_payload) || $encoded_payload === '') {
      return null;
    }

    $decoded = json_decode($encoded_payload, true);
    if (!is_array($decoded) || !array_key_exists('created_at', $decoded)) {
      return null;
    }

    $created_at = $decoded['created_at'];
    if (!is_int($created_at) && !is_numeric($created_at)) {
      return null;
    }

    return (int) $created_at;
  }

  private static function respond_forbidden(): void {
    wp_send_json_error(null, 403);
  }

  private static function respond_not_found(): void {
    wp_send_json_error(null, 404);
  }

  private static function respond_success(): void {
    wp_die('', '', ['response' => 204]);
  }
}
