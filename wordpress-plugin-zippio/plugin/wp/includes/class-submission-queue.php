<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * Async submission queue with persisted jobs, retries, and dead-letter handling.
 */
class Zippio_Submission_Queue {
  public const CRON_HOOK = 'zippio_process_servicem8_submission';

  public const RETRY_CRON_HOOK = 'zippio_retry_submission_jobs';

  public const RETENTION_CRON_HOOK = 'zippio_purge_expired_submission_jobs';

  private const MAX_ATTEMPTS = 3;

  private const UPLOAD_REF_TTL = DAY_IN_SECONDS;

  /** @var list<int> */
  private const BACKOFF_SECONDS = [60, 300, 900];

  public static function register(): void {
    add_action(self::CRON_HOOK, [self::class, 'process_submission'], 10, 1);
    add_action(self::RETRY_CRON_HOOK, [self::class, 'process_due_jobs']);
    add_action(self::RETENTION_CRON_HOOK, [self::class, 'purge_expired_submission_jobs']);
    add_action('admin_init', [self::class, 'maybe_process_due_jobs_disabled_cron'], 20);
    add_filter('cron_request', [self::class, 'filter_cron_request_loopback'], 10, 1);
    zippio_schedule_submission_retry_cron();
    zippio_schedule_submission_retention_purge_cron();
  }

  /**
   * Rewrite wp-cron.php loopback URLs for reverse-proxy / Docker dev environments.
   *
   * @param array{url: string, key: string, args: array<string, mixed>} $cron_request
   *
   * @return array{url: string, key: string, args: array<string, mixed>}
   */
  public static function filter_cron_request_loopback(array $cron_request): array {
    if (!isset($cron_request['url']) || !is_string($cron_request['url'])) {
      return $cron_request;
    }

    $loopback = zippio_submission_loopback_request($cron_request['url']);
    $cron_request['url'] = $loopback['url'];

    if ($loopback['headers'] === []) {
      return $cron_request;
    }

    $args = $cron_request['args'] ?? [];
    if (!is_array($args)) {
      $args = [];
    }

    $headers = $args['headers'] ?? [];
    if (!is_array($headers)) {
      $headers = [];
    }

    $args['headers'] = array_merge($headers, $loopback['headers']);
    $cron_request['args'] = $args;

    return $cron_request;
  }

  /**
   * Queue a ServiceM8 submission for async processing.
   *
   * Falls back to synchronous sync when queue storage fails.
   *
   * @param array<string, mixed> $data
   * @param array<string, mixed> $form
   *
   * @return array{success: bool, queued: bool, job_id?: string}
   */
  /**
   * Insert a slot hold and ServiceM8 queue row in one transaction.
   *
   * @param array<string, mixed> $data
   * @param array<string, mixed> $form
   *
   * @return array{success: bool, queued: bool, job_id?: string, error?: string}
   */
  public static function claim_servicem8_slot_and_enqueue(
    int $form_id,
    array $data,
    array $form,
    string $staff_uuid,
    string $slot_start,
  ): array {
    if (!Zippio_License::can_use_servicem8()) {
      return [
        'success' => false,
        'queued' => false,
        'error' => 'license',
      ];
    }

    if (self::servicem8_requires_reconnect()) {
      return [
        'success' => false,
        'queued' => false,
        'error' => 'reconnect',
      ];
    }

    global $wpdb;

    $job_id = wp_generate_uuid4();
    $wpdb->query('START TRANSACTION');

    $hold_result = zippio_slot_hold_repository()->insert($staff_uuid, $slot_start, $job_id);
    if ($hold_result === Zippio_Slot_Hold_Repository::INSERT_DUPLICATE) {
      $wpdb->query('ROLLBACK');

      return [
        'success' => false,
        'queued' => false,
        'error' => 'duplicate',
      ];
    }

    if ($hold_result !== Zippio_Slot_Hold_Repository::INSERT_OK) {
      $wpdb->query('ROLLBACK');

      return [
        'success' => false,
        'queued' => false,
        'error' => 'hold_failed',
      ];
    }

    $payload = [
      'data' => $data,
      'form' => $form,
      'created_at' => time(),
    ];

    $inserted = zippio_submission_job_repository()->create(
      $job_id,
      Zippio_Submission_Job_Repository::TYPE_SERVICEM8,
      $form_id,
      $payload,
      self::MAX_ATTEMPTS,
      self::format_datetime(time()),
    );

    if ($inserted === false) {
      $wpdb->query('ROLLBACK');

      return [
        'success' => false,
        'queued' => false,
        'error' => 'queue_failed',
      ];
    }

    $wpdb->query('COMMIT');

    self::hold_submission_upload_dir(self::extract_submission_upload_dir($payload));
    Zippio_Submission_Dispatcher::dispatch($job_id, (int) $payload['created_at']);

    return [
      'success' => true,
      'queued' => true,
      'job_id' => $job_id,
    ];
  }

  public static function enqueue_servicem8(int $form_id, array $data, array $form): array {
    if (!Zippio_License::can_use_servicem8()) {
      return [
        'success' => true,
        'queued' => false,
      ];
    }

    if (self::servicem8_requires_reconnect()) {
      return [
        'success' => false,
        'queued' => false,
      ];
    }

    return self::enqueue(
      Zippio_Submission_Job_Repository::TYPE_SERVICEM8,
      $form_id,
      $data,
      $form,
      static fn (): array => self::fallback_sync($data, $form),
    );
  }

  /**
   * Queue an admin notification email for async processing.
   *
   * @param array<string, mixed> $data
   * @param array<string, mixed> $form
   *
   * @return array{success: bool, queued: bool}
   */
  public static function enqueue_email_admin(int $form_id, array $data, array $form): array {
    return self::enqueue(
      Zippio_Submission_Job_Repository::TYPE_EMAIL_ADMIN,
      $form_id,
      $data,
      $form,
      static fn (): array => self::fallback_email_admin($data, $form),
    );
  }

  /**
   * Queue a customer confirmation email for async processing.
   *
   * @param array<string, mixed> $data
   * @param array<string, mixed> $form
   *
   * @return array{success: bool, queued: bool}
   */
  public static function enqueue_email_customer(int $form_id, array $data, array $form): array {
    return self::enqueue(
      Zippio_Submission_Job_Repository::TYPE_EMAIL_CUSTOMER,
      $form_id,
      $data,
      $form,
      static fn (): array => self::fallback_email_customer($data, $form),
    );
  }

  /**
   * Cron handler: process a queued ServiceM8 submission.
   */
  public static function process_submission(string $job_id): void {
    $repository = zippio_submission_job_repository();
    $row = $repository->find_by_job_id($job_id);

    if ($row === null) {
      return;
    }

    self::process_job_row($row);
  }

  /**
   * Secondary fallback when WP-Cron is disabled: process due retryable jobs on admin load.
   *
   * Primary retry path is the hourly {@see self::RETRY_CRON_HOOK} event plus loopback dispatch.
   */
  public static function maybe_process_due_jobs_disabled_cron(): void {
    if (!defined('DISABLE_WP_CRON') || !DISABLE_WP_CRON) {
      return;
    }

    if (!is_admin() || !current_user_can('manage_options')) {
      return;
    }

    self::process_due_jobs();
  }

  public static function process_due_jobs(int $limit = 5): void {
    $repository = zippio_submission_job_repository();
    $rows = $repository->find_retryable(self::format_datetime(time()), $limit);

    foreach ($rows as $row) {
      self::process_job_row($row);
    }
  }

  public static function get_dead_letter_count(): int {
    return zippio_submission_job_repository()->count_by_status(
      Zippio_Submission_Job_Repository::STATUS_DEAD_LETTER
    );
  }

  public static function purge_expired_submission_jobs(): int {
    $days = (int) apply_filters('zippio_submission_retention_days', 30);
    if ($days <= 0) {
      return 0;
    }

    $repository = zippio_submission_job_repository();
    $deleted = 0;
    $batch_size = 100;
    $max_batches = 20;

    for ($batch = 0; $batch < $max_batches; $batch++) {
      $rows = $repository->find_expired_finished($days, $batch_size);
      if ($rows === []) {
        break;
      }

      foreach ($rows as $row) {
        $id = isset($row['id']) ? (int) $row['id'] : 0;
        if ($id <= 0) {
          continue;
        }

        $payload = isset($row['payload']) && is_string($row['payload']) ? $row['payload'] : '';
        $submission_upload_dir = self::extract_submission_upload_dir_from_encoded_payload($payload);

        if (!$repository->delete_by_id($id)) {
          continue;
        }

        ++$deleted;

        if ($submission_upload_dir !== '' && !$repository->submission_upload_dir_is_referenced($submission_upload_dir)) {
          zippio_delete_submission_upload_dir($submission_upload_dir);
        }
      }

      if (count($rows) < $batch_size) {
        break;
      }
    }

    return $deleted;
  }

  /**
   * Move a dead-letter job back to pending and process it immediately.
   */
  public static function requeue_dead_letter(string $job_id): bool {
    if ($job_id === '') {
      return false;
    }

    $repository = zippio_submission_job_repository();
    $row = $repository->find_by_job_id($job_id);
    if ($row === null) {
      return false;
    }

    $status = isset($row['status']) ? (string) $row['status'] : '';
    if ($status !== Zippio_Submission_Job_Repository::STATUS_DEAD_LETTER) {
      return false;
    }

    $now = self::format_datetime(time());
    if (
      !$repository->update_by_job_id($job_id, [
        'status' => Zippio_Submission_Job_Repository::STATUS_PENDING,
        'attempts' => 0,
        'next_run_at' => $now,
        'last_error' => '',
      ])
    ) {
      return false;
    }

    $fresh = $repository->find_by_job_id($job_id);
    if ($fresh === null) {
      return false;
    }

    self::process_job_row($fresh);

    return true;
  }

  /**
   * Requeue every dead-letter job (newest first).
   */
  public static function requeue_all_dead_letters(int $limit = 50): int {
    $repository = zippio_submission_job_repository();
    $rows = $repository->find_by_status(
      Zippio_Submission_Job_Repository::STATUS_DEAD_LETTER,
      max(1, min($limit, 200)),
      0,
    );

    $requeued = 0;
    foreach ($rows as $row) {
      $job_id = isset($row['job_id']) ? (string) $row['job_id'] : '';
      if ($job_id !== '' && self::requeue_dead_letter($job_id)) {
        $requeued++;
      }
    }

    return $requeued;
  }

  /**
   * @param array<string, mixed> $row
   */
  public static function process_job_row(array $row): void {
    $job_id = isset($row['job_id']) ? (string) $row['job_id'] : '';
    if ($job_id === '') {
      return;
    }

    $status = isset($row['status']) ? (string) $row['status'] : '';
    if (
      $status === Zippio_Submission_Job_Repository::STATUS_SENT
      || $status === Zippio_Submission_Job_Repository::STATUS_DEAD_LETTER
    ) {
      return;
    }

    $repository = zippio_submission_job_repository();
    if (!$repository->try_claim_for_processing($job_id, self::format_datetime(time()))) {
      return;
    }

    $row = $repository->find_by_job_id($job_id) ?? $row;

    $payload = self::decode_payload($row['payload'] ?? null);
    $submission_upload_dir = self::extract_submission_upload_dir($payload);
    $type = isset($row['type']) ? (string) $row['type'] : '';

    if ($payload === null) {
      zippio_log_error('submission_queue', 'Invalid queued payload for job '.$job_id);
      self::finalize_job($job_id, $submission_upload_dir);

      return;
    }

    $data = $payload['data'] ?? null;
    $form = $payload['form'] ?? null;

    if (!is_array($data) || !is_array($form)) {
      zippio_log_error('submission_queue', 'Invalid queued payload for job '.$job_id);
      self::finalize_job($job_id, $submission_upload_dir);

      return;
    }

    switch ($type) {
      case Zippio_Submission_Job_Repository::TYPE_SERVICEM8:
        self::process_servicem8_job($job_id, $row, $data, $form, $submission_upload_dir);
        break;
      case Zippio_Submission_Job_Repository::TYPE_EMAIL_ADMIN:
        self::process_email_admin_job($job_id, $row, $data, $form, $submission_upload_dir);
        break;
      case Zippio_Submission_Job_Repository::TYPE_EMAIL_CUSTOMER:
        self::process_email_customer_job($job_id, $row, $data, $form, $submission_upload_dir);
        break;
      default:
        zippio_log_error('submission_queue', 'Unknown queued job type for job '.$job_id);
        self::finalize_job($job_id, $submission_upload_dir);
    }
  }

  /**
   * @param array<string, mixed> $row
   * @param array<string, mixed> $data
   * @param array<string, mixed> $form
   */
  private static function process_servicem8_job(
    string $job_id,
    array $row,
    array $data,
    array $form,
    string $submission_upload_dir,
  ): void {
    if (!Zippio_License::can_use_servicem8()) {
      self::finalize_job($job_id, $submission_upload_dir);

      return;
    }

    if (self::servicem8_requires_reconnect()) {
      self::finalize_servicem8_auth_failure(
        $job_id,
        $row,
        $submission_upload_dir,
        zippio_user_error_message('servicem8_auth_revoked'),
      );

      return;
    }

    $crmHandler = Zippio_CRM_Factory::create_for_form($form);
    if ($crmHandler === null) {
      zippio_log_error('servicem8_queue', 'CRM handler unavailable for queued job '.$job_id);
      self::finalize_job($job_id, $submission_upload_dir);

      return;
    }

    Zippio_ServiceM8_Sync::clear_last_failure_step();
    $send_result = $crmHandler->send_data($data, $form);
    $success = apply_filters(
      'zippio_submission_queue_send_data_result',
      $send_result,
      $job_id,
      $data,
      $form
    );

    if ($success === true) {
      self::finalize_job($job_id, $submission_upload_dir);

      return;
    }

    $failure_step = Zippio_ServiceM8_Sync::get_last_failure_step();
    $error_message = self::servicem8_failure_message($failure_step);

    if (self::is_servicem8_auth_failure_step($failure_step)) {
      self::finalize_servicem8_auth_failure($job_id, $row, $submission_upload_dir, $error_message);

      return;
    }

    self::handle_failure($job_id, $row, $submission_upload_dir, $error_message);
  }

  /**
   * @param array<string, mixed> $row
   * @param array<string, mixed> $data
   * @param array<string, mixed> $form
   */
  private static function process_email_admin_job(
    string $job_id,
    array $row,
    array $data,
    array $form,
    string $submission_upload_dir,
  ): void {
    $handler = new Zippio_Email_Handler();
    $send_result = $handler->send_data($data, $form);
    $success = apply_filters(
      'zippio_submission_queue_send_email_result',
      $send_result,
      $job_id,
      Zippio_Submission_Job_Repository::TYPE_EMAIL_ADMIN,
      $data,
      $form
    );

    if ($success === true) {
      self::finalize_job($job_id, $submission_upload_dir);

      return;
    }

    self::handle_failure($job_id, $row, $submission_upload_dir, 'Queued admin email failed');
  }

  /**
   * @param array<string, mixed> $row
   * @param array<string, mixed> $data
   * @param array<string, mixed> $form
   */
  private static function process_email_customer_job(
    string $job_id,
    array $row,
    array $data,
    array $form,
    string $submission_upload_dir,
  ): void {
    $handler = new Zippio_Customer_Email_Handler();
    $send_result = $handler->send_data($data, $form);
    $success = apply_filters(
      'zippio_submission_queue_send_email_result',
      $send_result,
      $job_id,
      Zippio_Submission_Job_Repository::TYPE_EMAIL_CUSTOMER,
      $data,
      $form
    );

    if ($success === true) {
      self::finalize_job($job_id, $submission_upload_dir);

      return;
    }

    self::handle_failure($job_id, $row, $submission_upload_dir, 'Queued customer email failed');
  }

  private static function servicem8_requires_reconnect(): bool {
    return (new Zippio_ServiceM8_OAuth_Tokens())->needs_reconnect_notice();
  }

  private static function is_servicem8_auth_failure_step(string $failure_step): bool {
    return in_array($failure_step, ['not_connected', 'auth_revoked'], true);
  }

  private static function servicem8_failure_message(string $failure_step): string {
    if ($failure_step === 'not_connected') {
      return zippio_user_error_message('servicem8_not_connected');
    }

    if ($failure_step === 'auth_revoked') {
      return zippio_user_error_message('servicem8_auth_revoked');
    }

    return $failure_step !== ''
      ? 'Queued ServiceM8 sync failed: '.$failure_step
      : 'Queued ServiceM8 sync failed';
  }

  /**
   * @param array<string, mixed> $row
   */
  private static function finalize_servicem8_auth_failure(
    string $job_id,
    array $row,
    string $submission_upload_dir,
    string $error_message,
  ): void {
    zippio_log_error('submission_queue', $error_message.' for job '.$job_id);

    $attempts = isset($row['attempts']) ? (int) $row['attempts'] : 0;
    zippio_submission_job_repository()->update_by_job_id($job_id, [
      'status' => Zippio_Submission_Job_Repository::STATUS_DEAD_LETTER,
      'attempts' => $attempts + 1,
      'last_error' => $error_message,
    ]);
    self::release_slot_hold_for_job($job_id);
    self::release_submission_upload_dir($submission_upload_dir);
  }

  /**
   * @param array<string, mixed> $row
   */
  private static function handle_failure(
    string $job_id,
    array $row,
    string $submission_upload_dir,
    string $error_message,
  ): void {
    zippio_log_error('submission_queue', $error_message.' for job '.$job_id);

    $attempts = isset($row['attempts']) ? (int) $row['attempts'] : 0;
    $max_attempts = isset($row['max_attempts']) ? (int) $row['max_attempts'] : self::MAX_ATTEMPTS;
    $new_attempts = $attempts + 1;
    $repository = zippio_submission_job_repository();

    if ($new_attempts >= $max_attempts) {
      $repository->update_by_job_id($job_id, [
        'status' => Zippio_Submission_Job_Repository::STATUS_DEAD_LETTER,
        'attempts' => $new_attempts,
        'last_error' => $error_message,
      ]);
      self::release_slot_hold_for_job($job_id);
      self::release_submission_upload_dir($submission_upload_dir);

      return;
    }

    $delay = self::backoff_seconds($new_attempts);
    $next_run_at = self::format_datetime(time() + $delay);

    $repository->update_by_job_id($job_id, [
      'status' => Zippio_Submission_Job_Repository::STATUS_FAILED,
      'attempts' => $new_attempts,
      'next_run_at' => $next_run_at,
      'last_error' => $error_message,
    ]);
  }

  private static function backoff_seconds(int $attempt): int {
    $index = max(0, min($attempt - 1, count(self::BACKOFF_SECONDS) - 1));

    return self::BACKOFF_SECONDS[$index];
  }

  private static function format_datetime(int $timestamp): string {
    return gmdate('Y-m-d H:i:s', $timestamp);
  }

  /**
   * @return array<string, mixed>|null
   */
  private static function decode_payload(mixed $encoded): ?array {
    if (!is_string($encoded) || $encoded === '') {
      return null;
    }

    $decoded = json_decode($encoded, true);

    return is_array($decoded) ? $decoded : null;
  }

  /**
   * @param array<string, mixed> $data
   * @param array<string, mixed> $form
   *
   * @return array{success: bool, queued: bool}
   */
  private static function enqueue(
    string $type,
    int $form_id,
    array $data,
    array $form,
    callable $fallback,
  ): array {
    $job_id = wp_generate_uuid4();
    $payload = [
      'data' => $data,
      'form' => $form,
      'created_at' => time(),
    ];

    $repository = zippio_submission_job_repository();
    $inserted = $repository->create(
      $job_id,
      $type,
      $form_id,
      $payload,
      self::MAX_ATTEMPTS,
      self::format_datetime(time()),
    );

    if ($inserted === false) {
      if (apply_filters('zippio_allow_sync_fallback', false)) {
        return $fallback();
      }

      return [
        'success' => false,
        'queued' => false,
      ];
    }

    self::hold_submission_upload_dir(self::extract_submission_upload_dir($payload));
    Zippio_Submission_Dispatcher::dispatch($job_id, (int) $payload['created_at']);

    return [
      'success' => true,
      'queued' => true,
      'job_id' => $job_id,
    ];
  }

  /**
   * @param array<string, mixed> $data
   * @param array<string, mixed> $form
   *
   * @return array{success: bool, queued: bool}
   */
  private static function fallback_email_admin(array $data, array $form): array {
    $handler = new Zippio_Email_Handler();

    return [
      'success' => $handler->send_data($data, $form),
      'queued' => false,
    ];
  }

  /**
   * @param array<string, mixed> $data
   * @param array<string, mixed> $form
   *
   * @return array{success: bool, queued: bool}
   */
  private static function fallback_email_customer(array $data, array $form): array {
    $handler = new Zippio_Customer_Email_Handler();

    return [
      'success' => $handler->send_data($data, $form),
      'queued' => false,
    ];
  }
  /**
   * @param array<string, mixed> $data
   * @param array<string, mixed> $form
   *
   * @return array{success: bool, queued: bool}
   */
  private static function fallback_sync(array $data, array $form): array {
    if (!Zippio_License::can_use_servicem8()) {
      return [
        'success' => false,
        'queued' => false,
      ];
    }

    $crmHandler = Zippio_CRM_Factory::create_for_form($form);
    if ($crmHandler === null) {
      return [
        'success' => false,
        'queued' => false,
      ];
    }

    return [
      'success' => $crmHandler->send_data($data, $form),
      'queued' => false,
    ];
  }

  /**
   * @param mixed $payload
   */
  private static function extract_submission_upload_dir($payload): string {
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

  private static function extract_submission_upload_dir_from_encoded_payload(string $encoded_payload): string {
    if ($encoded_payload === '') {
      return '';
    }

    $payload = json_decode($encoded_payload, true);

    return self::extract_submission_upload_dir(is_array($payload) ? $payload : []);
  }

  private static function finalize_job(string $job_id, string $submission_upload_dir = ''): void {
    self::release_submission_upload_dir($submission_upload_dir);
    self::release_slot_hold_for_job($job_id);
    zippio_submission_job_repository()->mark_sent($job_id);
  }

  private static function release_slot_hold_for_job(string $job_id): void {
    $row = zippio_submission_job_repository()->find_by_job_id($job_id);
    if ($row === null) {
      return;
    }

    if (($row['type'] ?? '') !== Zippio_Submission_Job_Repository::TYPE_SERVICEM8) {
      return;
    }

    zippio_slot_hold_repository()->delete_by_submission_job_id($job_id);
  }

  private static function hold_submission_upload_dir(string $submission_upload_dir): void {
    if ($submission_upload_dir === '') {
      return;
    }

    $key = self::upload_dir_ref_key($submission_upload_dir);
    $count = (int) get_transient($key);
    set_transient($key, $count + 1, self::UPLOAD_REF_TTL);
  }

  private static function release_submission_upload_dir(string $submission_upload_dir): void {
    if ($submission_upload_dir === '') {
      return;
    }

    $key = self::upload_dir_ref_key($submission_upload_dir);
    $count = (int) get_transient($key);
    if ($count <= 1) {
      delete_transient($key);
      zippio_delete_submission_upload_dir($submission_upload_dir);

      return;
    }

    set_transient($key, $count - 1, self::UPLOAD_REF_TTL);
  }

  private static function upload_dir_ref_key(string $submission_upload_dir): string {
    return 'zippio_upload_ref_'.md5($submission_upload_dir);
  }
}
