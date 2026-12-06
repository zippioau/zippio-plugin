<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

class Zippio_Submission_Delivery_Admin {
  public const ADMIN_POST_RETRY_JOB = 'zippio_retry_submission_job';

  public const ADMIN_POST_RETRY_ALL = 'zippio_retry_all_submission_jobs';

  public function __construct() {
    add_action('admin_post_'.self::ADMIN_POST_RETRY_JOB, [$this, 'handle_retry_job']);
    add_action('admin_post_'.self::ADMIN_POST_RETRY_ALL, [$this, 'handle_retry_all']);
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
}