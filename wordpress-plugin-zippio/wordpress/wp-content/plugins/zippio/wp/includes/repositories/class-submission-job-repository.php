<?php

defined('ABSPATH') || exit;

class Zippio_Submission_Job_Repository {
  public const STATUS_PENDING = 'pending';

  public const STATUS_PROCESSING = 'processing';

  public const STATUS_SENT = 'sent';

  public const STATUS_FAILED = 'failed';

  public const STATUS_DEAD_LETTER = 'dead_letter';

  public const TYPE_SERVICEM8 = 'servicem8';

  public const TYPE_EMAIL_ADMIN = 'email_admin';

  public const TYPE_EMAIL_CUSTOMER = 'email_customer';

  /**
   * @param array<string, mixed> $payload
   */
  public function create(
    string $job_id,
    string $type,
    int $form_id,
    array $payload,
    int $max_attempts,
    string $next_run_at,
  ): int|false {
    global $wpdb;

    $encoded_payload = wp_json_encode($payload);
    if ($encoded_payload === false) {
      return false;
    }

    $result = $wpdb->insert(
      $this->get_table(),
      [
        'job_id' => $job_id,
        'type' => $type,
        'form_id' => $form_id,
        'payload' => $encoded_payload,
        'status' => self::STATUS_PENDING,
        'attempts' => 0,
        'max_attempts' => $max_attempts,
        'next_run_at' => $next_run_at,
        'last_error' => null,
      ],
      ['%s', '%s', '%d', '%s', '%s', '%d', '%d', '%s', '%s']
    );

    if ($result === false) {
      return false;
    }

    return (int) $wpdb->insert_id;
  }

  /**
   * @return array<string, mixed>|null
   */
  public function find_by_job_id(string $job_id): ?array {
    global $wpdb;

    $table = $this->get_table();
    $row = $wpdb->get_row(
      $wpdb->prepare("SELECT * FROM $table WHERE job_id = %s", $job_id),
      ARRAY_A
    );

    return is_array($row) ? $row : null;
  }

  /**
   * @return array<int, array<string, mixed>>
   */
  public function find_due_pending(string $now, int $limit = 10): array {
    global $wpdb;

    $table = $this->get_table();
    $rows = $wpdb->get_results(
      $wpdb->prepare(
        "SELECT * FROM $table WHERE status = %s AND next_run_at <= %s ORDER BY next_run_at ASC LIMIT %d",
        self::STATUS_PENDING,
        $now,
        $limit
      ),
      ARRAY_A
    );

    return is_array($rows) ? $rows : [];
  }

  /**
   * @return array<int, array<string, mixed>>
   */
  public function find_retryable(string $now, int $limit = 10): array {
    global $wpdb;

    $table = $this->get_table();
    $rows = $wpdb->get_results(
      $wpdb->prepare(
        "SELECT * FROM $table WHERE status IN (%s, %s) AND next_run_at <= %s ORDER BY next_run_at ASC LIMIT %d",
        self::STATUS_PENDING,
        self::STATUS_FAILED,
        $now,
        $limit
      ),
      ARRAY_A
    );

    return is_array($rows) ? $rows : [];
  }

  public function has_sent_job_of_type(string $type): bool {
    global $wpdb;

    $table = $this->get_table();
    $found = $wpdb->get_var(
      $wpdb->prepare(
        "SELECT 1 FROM $table WHERE status = %s AND type = %s LIMIT 1",
        self::STATUS_SENT,
        $type,
      ),
    );

    return $found !== null;
  }

  public function count_by_status(string $status): int {
    global $wpdb;

    $table = $this->get_table();
    $count = $wpdb->get_var(
      $wpdb->prepare("SELECT COUNT(*) FROM $table WHERE status = %s", $status)
    );

    return is_numeric($count) ? (int) $count : 0;
  }

  /**
   * @return array<int, array<string, mixed>>
   */
  public function find_by_status(string $status, int $limit = 50, int $offset = 0): array {
    global $wpdb;

    $limit = max(1, min($limit, 200));
    $offset = max(0, $offset);

    $table = $this->get_table();
    $rows = $wpdb->get_results(
      $wpdb->prepare(
        "SELECT * FROM $table WHERE status = %s ORDER BY updated_at DESC, id DESC LIMIT %d OFFSET %d",
        $status,
        $limit,
        $offset
      ),
      ARRAY_A
    );

    return is_array($rows) ? $rows : [];
  }

  /**
   * @param array<string, mixed> $fields
   */
  public function update_by_job_id(string $job_id, array $fields): bool {
    global $wpdb;

    $allowed = ['status', 'attempts', 'next_run_at', 'last_error'];
    $values = [];
    $formats = [];

    foreach ($allowed as $column) {
      if (!array_key_exists($column, $fields)) {
        continue;
      }

      $values[$column] = $fields[$column];
      if ($column === 'attempts') {
        $formats[] = '%d';
        continue;
      }

      $formats[] = '%s';
    }

    if ($values === []) {
      return false;
    }

    $result = $wpdb->update(
      $this->get_table(),
      $values,
      ['job_id' => $job_id],
      $formats,
      ['%s']
    );

    return $result !== false;
  }

  public function mark_sent(string $job_id): bool {
    return $this->update_by_job_id($job_id, [
      'status' => self::STATUS_SENT,
    ]);
  }

  /**
   * Atomically mark a due pending/failed job as processing so only one worker runs it.
   */
  public function try_claim_for_processing(string $job_id, string $now): bool {
    $row = $this->find_by_job_id($job_id);
    if ($row === null) {
      return false;
    }

    $status = isset($row['status']) ? (string) $row['status'] : '';
    if ($status === self::STATUS_PROCESSING) {
      $updated_at = isset($row['updated_at']) ? (string) $row['updated_at'] : '';
      $stale_before = gmdate('Y-m-d H:i:s', strtotime($now.' UTC') - 900);
      if ($updated_at === '' || $updated_at > $stale_before) {
        return false;
      }
    } elseif ($status !== self::STATUS_PENDING && $status !== self::STATUS_FAILED) {
      return false;
    }

    if ($status === self::STATUS_PENDING) {
      $next_run_at = isset($row['next_run_at']) ? (string) $row['next_run_at'] : '';
      if ($next_run_at !== '' && $next_run_at > $now) {
        return false;
      }
    }

    global $wpdb;

    $updated = $wpdb->update(
      $this->get_table(),
      ['status' => self::STATUS_PROCESSING],
      [
        'job_id' => $job_id,
        'status' => $status,
      ],
      ['%s'],
      ['%s', '%s'],
    );

    return $updated === 1;
  }

  public function delete_by_job_id(string $job_id): bool {
    global $wpdb;

    $result = $wpdb->delete($this->get_table(), ['job_id' => $job_id], ['%s']);

    return $result !== false;
  }

  public function delete_by_id(int $id): bool {
    global $wpdb;

    $result = $wpdb->delete($this->get_table(), ['id' => $id], ['%d']);

    return $result !== false;
  }

  /**
   * @return array<int, array<string, mixed>>
   */
  public function find_expired_finished(int $days, int $limit = 100): array {
    global $wpdb;

    $limit = max(1, min($limit, 200));
    $table = $this->get_table();
    $rows = $wpdb->get_results(
      $wpdb->prepare(
        "SELECT id, job_id, payload FROM $table WHERE status IN (%s, %s) AND updated_at < DATE_SUB(NOW(), INTERVAL %d DAY) ORDER BY id ASC LIMIT %d",
        self::STATUS_SENT,
        self::STATUS_DEAD_LETTER,
        $days,
        $limit
      ),
      ARRAY_A
    );

    return is_array($rows) ? $rows : [];
  }

  public function submission_upload_dir_is_referenced(string $dir): bool {
    if ($dir === '') {
      return false;
    }

    global $wpdb;

    $table = $this->get_table();
    $rows = $wpdb->get_results("SELECT payload FROM $table", ARRAY_A);
    if (!is_array($rows)) {
      return false;
    }

    foreach ($rows as $row) {
      if (!is_array($row)) {
        continue;
      }

      $payload = json_decode((string) ($row['payload'] ?? ''), true);
      if (!is_array($payload)) {
        continue;
      }

      $data = $payload['data'] ?? null;
      if (!is_array($data)) {
        continue;
      }

      $candidate = $data['submission_upload_dir'] ?? '';
      if (is_string($candidate) && $candidate === $dir) {
        return true;
      }
    }

    return false;
  }

  private function get_table(): string {
    global $wpdb;

    return $wpdb->prefix.'zippio_submission_jobs';
  }
}
