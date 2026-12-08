<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

class Zippio_Submission_Delivery_Admin {
  public const ADMIN_POST_RETRY_JOB = 'zippio_retry_submission_job';

  public const ADMIN_POST_RETRY_ALL = 'zippio_retry_all_submission_jobs';

  public const ADMIN_POST_DELETE_BY_EMAIL = 'zippio_delete_submissions_by_email';

  public const ADMIN_POST_EXPORT_BY_EMAIL = 'zippio_export_submissions_by_email';

  public function __construct() {
    add_action('admin_post_'.self::ADMIN_POST_RETRY_JOB, [$this, 'handle_retry_job']);
    add_action('admin_post_'.self::ADMIN_POST_RETRY_ALL, [$this, 'handle_retry_all']);
    add_action('admin_post_'.self::ADMIN_POST_DELETE_BY_EMAIL, [$this, 'handle_delete_submissions_by_email']);
    add_action('admin_post_'.self::ADMIN_POST_EXPORT_BY_EMAIL, [$this, 'handle_export_submissions_by_email']);
  }

  public function render_page(): void {
    Zippio_Admin_Access::enforce_page_access(require_core_access: true);

    $failed_jobs = zippio_submission_job_repository()->find_by_status(
      Zippio_Submission_Job_Repository::STATUS_DEAD_LETTER,
      100,
      0,
    );

    include ZIPPIO_PLUGIN_DIR.'admin/delivery-failures.php';
  }

  public function handle_retry_job(): void {
    $this->require_manage_options();

    $job_id = isset($_POST['job_id']) ? sanitize_text_field(wp_unslash((string) $_POST['job_id'])) : '';
    $this->verify_nonce(self::ADMIN_POST_RETRY_JOB);

    $retried = $job_id !== '' && Zippio_Submission_Queue::requeue_dead_letter($job_id);

    $this->redirect_after_retry($retried ? 1 : 0);
  }

  public function handle_retry_all(): void {
    $this->require_manage_options();
    $this->verify_nonce(self::ADMIN_POST_RETRY_ALL);

    $requeued = Zippio_Submission_Queue::requeue_all_dead_letters(100);

    $this->redirect_after_retry($requeued);
  }

  public function handle_delete_submissions_by_email(): void {
    $this->require_manage_options();
    $this->verify_nonce(self::ADMIN_POST_DELETE_BY_EMAIL);

    $email = isset($_POST['email']) ? sanitize_email(wp_unslash((string) $_POST['email'])) : '';
    if ($email === '') {
      wp_die('A valid email address is required.');
    }

    $repository = zippio_submission_job_repository();
    $matches = $repository->find_by_visitor_email($email);
    $deleted = 0;

    foreach ($matches as $row) {
      $id = isset($row['id']) ? (int) $row['id'] : 0;
      if ($id <= 0) {
        continue;
      }

      $submission_upload_dir = self::extract_submission_upload_dir_from_encoded_payload(
        isset($row['payload']) && is_string($row['payload']) ? $row['payload'] : '',
      );

      if (!$repository->delete_by_id($id)) {
        continue;
      }

      ++$deleted;

      if ($submission_upload_dir !== '' && !$repository->submission_upload_dir_is_referenced($submission_upload_dir)) {
        zippio_delete_submission_upload_dir($submission_upload_dir);
      }
    }

    $args = [
      'page' => Zippio_Admin_Access::PAGE_DELIVERY_FAILURES,
      'deleted' => (string) $deleted,
    ];

    wp_safe_redirect(add_query_arg($args, admin_url('admin.php')));
    exit;
  }

  public function handle_export_submissions_by_email(): void {
    $this->require_manage_options();
    $this->verify_nonce(self::ADMIN_POST_EXPORT_BY_EMAIL);

    $email = isset($_POST['email']) ? sanitize_email(wp_unslash((string) $_POST['email'])) : '';
    if ($email === '') {
      wp_die('A valid email address is required.');
    }

    $rows = zippio_submission_job_repository()->find_by_visitor_email($email);
    $export_rows = [];

    foreach ($rows as $row) {
      if (!is_array($row)) {
        continue;
      }

      $entry = $row;
      $decoded = json_decode((string) ($row['payload'] ?? ''), true);
      $entry['payload'] = is_array($decoded) ? $decoded : null;
      $export_rows[] = $entry;
    }

    $body = wp_json_encode($export_rows);
    if ($body === false) {
      $body = '[]';
    }

    $filename = 'zippio-submissions-'.$email.'.json';

    if (!empty($GLOBALS['zippio_test_capture_download'])) {
      $GLOBALS['zippio_test_last_download'] = [
        'filename' => $filename,
        'body' => $body,
      ];
      throw new RuntimeException('zippio_test_download_capture');
    }

    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="'.$filename.'"');
    echo $body;
    exit;
  }

  private function redirect_after_retry(int $requeued_count): void {
    $args = [
      'page' => Zippio_Admin_Access::PAGE_DELIVERY_FAILURES,
    ];

    if ($requeued_count > 0) {
      $args['retried'] = (string) $requeued_count;
    } else {
      $args['retry_error'] = '1';
    }

    wp_safe_redirect(add_query_arg($args, admin_url('admin.php')));
    exit;
  }

  private function require_manage_options(): void {
    if (!current_user_can('manage_options')) {
      wp_die('You do not have sufficient permissions to access this page.');
    }
  }

  private function verify_nonce(string $action): void {
    $nonce = isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash((string) $_POST['_wpnonce'])) : '';
    if ($nonce === '' || !wp_verify_nonce($nonce, $action)) {
      wp_die('Security check failed');
    }
  }

  private static function extract_submission_upload_dir_from_encoded_payload(string $encoded_payload): string {
    if ($encoded_payload === '') {
      return '';
    }

    $payload = json_decode($encoded_payload, true);
    if (!is_array($payload)) {
      return '';
    }

    $data = $payload['data'] ?? null;
    if (!is_array($data)) {
      return '';
    }

    $submission_upload_dir = $data['submission_upload_dir'] ?? '';

    return is_string($submission_upload_dir) ? $submission_upload_dir : '';
  }
}