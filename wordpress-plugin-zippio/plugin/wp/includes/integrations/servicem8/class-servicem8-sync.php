<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * ServiceM8 sync orchestrator — business workflow for form submissions.
 */
class Zippio_ServiceM8_Sync {
  private Zippio_ServiceM8_Api_Client $client;

  private static string $last_failure_step = '';

  public function __construct(Zippio_ServiceM8_Api_Client $client) {
    $this->client = $client;
  }

  public static function get_last_failure_step(): string {
    return self::$last_failure_step;
  }

  public static function clear_last_failure_step(): void {
    self::$last_failure_step = '';
  }

  public function sync($data, $form) {
    self::$last_failure_step = '';

    if (empty($data) || !is_array($data)) {
      zippio_log_error('servicem8_api', 'Invalid or empty form data');
      return $this->fail_at('invalid_data');
    }

    if (!$this->client->is_authenticated()) {
      zippio_log_error('servicem8_api', 'ServiceM8 is not connected');
      return $this->fail_at('not_connected');
    }

    try {
      $client_id = $this->search_client($data, $form);
      if (!$client_id) {
        if (self::$last_failure_step === 'auth_revoked') {
          return false;
        }

        $client_id = $this->create_client($data, $form);
        if (!$client_id) {
          return $this->fail_at('create_client');
        }
      }

      $job_id = $this->create_job($data, $form, $client_id);
      if (!$job_id) {
        return $this->fail_at('create_job');
      }

      $contact_id = $this->create_job_contact($data, $form, $job_id, 'job');
      if (!$contact_id) {
        return $this->fail_at('create_job_contact');
      }

      $billing_contact_id = $this->create_job_contact($data, $form, $job_id, 'billing');
      if (!$billing_contact_id) {
        return $this->fail_at('create_billing_contact');
      }

      if (!$this->create_job_activity($data, $form, $job_id)) {
        zippio_log_error('servicem8_api', 'job activity create failed after job was created');
        if ($this->booking_schedule_context($data, $form) !== null) {
          return $this->fail_at('create_job_activity');
        }
      }

      if (!empty($data['files'])) {
        foreach ($data['files'] as $file) {
          if (!is_array($file) || empty($file['path']) || !is_string($file['path'])) {
            return $this->fail_at('upload_attachment');
          }

          $attachment_name = isset($file['name']) && is_string($file['name']) && $file['name'] !== ''
            ? $file['name']
            : basename($file['path']);

          if (!$this->upload_job_attachment($job_id, $file['path'], $attachment_name)) {
            return $this->fail_at('upload_attachment');
          }
        }
      }

      return true;
    } catch (Exception $err) {
      zippio_log_error('servicem8_api', $err);
      return $this->fail_at('exception');
    }
  }

  private function search_client($data, $form) {
    $last = Zippio_Template_Sanitizer::substitute($data, $form['servicem8']['job_contact_last']);
    $first = Zippio_Template_Sanitizer::substitute($data, $form['servicem8']['job_contact_first']);

    $filter = $this->client->build_client_search_filter($first, $last);
    if ($filter === false) {
      return false;
    }

    $result = $this->client->request('GET', 'company.json?$filter='.rawurlencode($filter), null, ['timeout' => 10]);
    if ($this->request_failed($result)) {
      return false;
    }

    $response_body = json_decode($result['body'], true);
    if (is_array($response_body) && isset($response_body[0]['uuid'])) {
      $client_uuid = (string) $response_body[0]['uuid'];
      if ($this->is_valid_record_uuid($client_uuid)) {
        return $client_uuid;
      }

      zippio_log_error(
        'servicem8_api_response',
        'client search returned invalid uuid',
        $result['code'],
        $result['correlation_id'] ?? null
      );
      return false;
    }

    zippio_log_error(
      'servicem8_api_response',
      'client search returned no matches',
      $result['code'],
      $result['correlation_id'] ?? null
    );
    return false;
  }

  private function create_client($data, $form) {
    $last = Zippio_Template_Sanitizer::substitute($data, $form['servicem8']['job_contact_last']);
    $first = Zippio_Template_Sanitizer::substitute($data, $form['servicem8']['job_contact_first']);

    $type = 'Company';
    if (!empty($form['servicem8']['client_type'])) {
      $type = $form['servicem8']['client_type'];
    }

    $record_uuid = $this->new_record_uuid();
    $payload = [
      'uuid' => $record_uuid,
      'type' => $type,
    ];
    $name = [];
    if (!empty($first)) $name[] = $first;
    if (!empty($last)) $name[] = $last;
    if (!empty($name)) $payload['name'] = implode(' ', $name);

    $result = $this->client->request('POST', 'company.json', $payload, ['timeout' => 10]);

    return $this->resolve_created_uuid(
      $result,
      $record_uuid,
      'servicem8_api_response',
      'company create failed'
    );
  }

  private function create_job($data, $form, $client_id) {
    $description = Zippio_Template_Sanitizer::substitute($data, $form['servicem8']['job_description']);
    $work_completed = Zippio_Template_Sanitizer::substitute($data, $form['servicem8']['work_completed']);
    $address = Zippio_Template_Sanitizer::substitute($data, $form['servicem8']['job_address']);
    $booking_context = $this->booking_schedule_context($data, $form);
    $parsed = $this->resolve_job_date($data, $form);
    $record_uuid = $this->new_record_uuid();
    $payload = [
      'uuid' => $record_uuid,
      'company_uuid' => $client_id,
      'job_address' => $address,
      'job_description' => $description,
      'work_done_description' => $work_completed,
      'status' => 'Quote',
    ];
    if (!empty($form['servicem8']['staff_uuid'])) {
      $payload['created_by_staff_uuid'] = $form['servicem8']['staff_uuid'];
    }
    if (!empty($form['servicem8']['job_category_uuid'])) {
      $payload['category_uuid'] = $form['servicem8']['job_category_uuid'];
    }
    if ($booking_context !== null) {
      // Omit timed job.date; scheduled activity carries the diary slot (see booking_schedule_context).
    } elseif ($parsed !== null) {
      $datetime = [$parsed['date']];
      if ($parsed['time'] !== null) {
        $datetime[] = $parsed['time'];
      }
      $payload['date'] = implode('T', $datetime);
    } else {
      $payload['date'] = wp_date('Y-m-d');
    }

    $result = $this->client->request('POST', 'job.json', $payload, ['timeout' => 10]);

    return $this->resolve_created_uuid(
      $result,
      $record_uuid,
      'servicem8_api_response',
      'job create failed'
    );
  }

  private function create_job_contact($data, $form, $job_id, $type) {
    $last = Zippio_Template_Sanitizer::substitute($data, $form['servicem8']['job_contact_last']);
    $first = Zippio_Template_Sanitizer::substitute($data, $form['servicem8']['job_contact_first']);
    $email = Zippio_Template_Sanitizer::substitute($data, $form['servicem8']['job_contact_email']);
    $phone = Zippio_Template_Sanitizer::substitute($data, $form['servicem8']['job_contact_phone']);
    $mobile = Zippio_Template_Sanitizer::substitute($data, $form['servicem8']['job_contact_mobile']);

    $payload = [
      'type' => $this->normalize_job_contact_type($type),
      'job_uuid' => $job_id,
    ];
    if (!empty($last)) $payload['last'] = $last;
    if (!empty($first)) $payload['first'] = $first;
    if (!empty($email)) $payload['email'] = $email;
    if (!empty($phone)) $payload['phone'] = $phone;
    if (!empty($mobile)) $payload['mobile'] = $mobile;

    if (!$this->job_contact_payload_has_data($payload)) {
      return true;
    }

    $result = $this->client->request('POST', 'jobcontact.json', $payload, ['timeout' => 10]);

    return $this->post_create_succeeded(
      $result,
      'servicem8_api_response',
      'job contact create missing x-record-uuid header'
    );
  }

  private function create_job_activity($data, $form, $job_id) {
    $payload = [
      'active' => 1,
      'job_uuid' => $job_id,
      'activity_was_scheduled' => 1,
    ];

    if (!empty($form['servicem8']['staff_uuid'])) {
      $payload['staff_uuid'] = $form['servicem8']['staff_uuid'];
    }

    $parsed = $this->resolve_job_date($data, $form);
    if ($parsed !== null) {
      $payload['start_date'] = $parsed['time'] !== null
        ? $parsed['date'].' '.$parsed['time']
        : $parsed['date'];
      $payload['end_date'] = wp_date('Y-m-d H:i:s', $parsed['timestamp'] + HOUR_IN_SECONDS);
    }

    $result = $this->client->request('POST', 'jobactivity.json', $payload, ['timeout' => 10]);

    return $this->post_create_succeeded(
      $result,
      'servicem8_api_response',
      'job activity create missing x-record-uuid header'
    );
  }

  private function upload_job_attachment(string $job_id, string $file_path, string $attachment_name): bool {
    $result = $this->client->upload_job_attachment($job_id, $file_path, $attachment_name, [
      'timeout' => 30,
      'error_context' => 'servicem8_attachment',
    ]);

    if ($this->request_failed($result)) {
      return false;
    }

    return true;
  }

  /**
   * @return array<int, array<string, mixed>>
   */
  private function decode_form_fields(array $form): array {
    $raw = $form['fields'] ?? [];
    if (is_string($raw)) {
      $decoded = json_decode($raw, true);

      return is_array($decoded) ? $decoded : [];
    }

    if (is_array($raw)) {
      return $raw;
    }

    return [];
  }

  /**
   * Diary-backed timed booking context, or null for lead / non-diary forms.
   *
   * @param array<string, mixed> $data
   * @param array<string, mixed> $form
   *
   * @return array{
   *   staff_uuid: string,
   *   parsed: array{date: string, time: string, timestamp: int},
   *   diary_variables: array{date: string, time: string}
   * }|null
   */
  private function booking_schedule_context(array $data, array $form): ?array {
    $servicem8 = $form['servicem8'] ?? [];
    if (!is_array($servicem8)) {
      $decoded = json_decode((string) $servicem8, true);
      $servicem8 = is_array($decoded) ? $decoded : [];
    }

    $fields = $this->decode_form_fields($form);
    $diary_variables = zippio_servicem8_diary_list_field_variables($servicem8, $fields);
    if ($diary_variables === null) {
      return null;
    }

    $parsed = $this->resolve_job_date($data, $form);
    if ($parsed === null || $parsed['time'] === null) {
      return null;
    }

    $staff_uuid = trim((string) ($servicem8['staff_uuid'] ?? ''));
    if ($staff_uuid === '') {
      return null;
    }

    return [
      'staff_uuid' => $staff_uuid,
      'parsed' => [
        'date' => $parsed['date'],
        'time' => $parsed['time'],
        'timestamp' => $parsed['timestamp'],
      ],
      'diary_variables' => $diary_variables,
    ];
  }

  /**
   * @param array<string, mixed> $data
   * @param array<string, mixed> $form
   * @return array{date: string, time: ?string, timestamp: int}|null
   */
  private function resolve_job_date(array $data, array $form): ?array {
    if (empty($form['servicem8']['job_date'])) {
      return null;
    }

    $date = Zippio_Template_Sanitizer::substitute($data, $form['servicem8']['job_date']);
    $time = null;
    if (!empty($form['servicem8']['job_time'])) {
      $time = Zippio_Template_Sanitizer::substitute($data, $form['servicem8']['job_time']);
    }

    return zippio_parse_submission_datetime($date, $time);
  }

  private function normalize_job_contact_type(string $type): string {
    if ($type === 'billing') {
      return 'Billing Contact';
    }

    if ($type === 'job') {
      return 'Job Contact';
    }

    return $type;
  }

  /**
   * @param array<string, mixed> $payload
   */
  private function job_contact_payload_has_data(array $payload): bool {
    foreach (['last', 'first', 'email', 'phone', 'mobile'] as $field) {
      if (!empty($payload[$field])) {
        return true;
      }
    }

    return false;
  }

  private function new_record_uuid(): string {
    return wp_generate_uuid4();
  }

  private function fail_at(string $step): bool {
    self::$last_failure_step = $step;

    return false;
  }

  /**
   * @param array{auth_failed?: bool}|false $result
   */
  private function request_failed($result): bool {
    if ($this->is_auth_failure($result)) {
      $this->fail_at('auth_revoked');

      return true;
    }

    if (Zippio_ServiceM8_Api_Client::is_failed_response($result)) {
      return true;
    }

    return $result === false;
  }

  /**
   * @param array{auth_failed?: bool}|false $result
   */
  private function is_auth_failure($result): bool {
    return is_array($result) && !empty($result['auth_failed']);
  }

  /**
   * @param array{code: int, body: string, correlation_id?: string, auth_failed?: bool}|false $result
   */
  private function post_create_succeeded($result, string $errorContext, string $errorMessage): bool {
    if ($this->request_failed($result)) {
      return false;
    }

    $record_uuid = $this->client->extract_record_uuid($result);
    if ($record_uuid !== null && !$this->is_valid_record_uuid($record_uuid)) {
      zippio_log_error(
        $errorContext,
        'invalid x-record-uuid header',
        $result['code'],
        $result['correlation_id'] ?? null
      );

      return false;
    }

    return true;
  }

  /**
   * @param array{code: int, body: string, correlation_id?: string, auth_failed?: bool}|false $result
   */
  private function resolve_created_uuid($result, string $supplied_uuid, string $errorContext, string $errorMessage) {
    if ($this->request_failed($result)) {
      return false;
    }

    $header_uuid = $this->client->extract_record_uuid($result);
    if ($header_uuid !== null) {
      if ($this->is_valid_record_uuid($header_uuid)) {
        return $header_uuid;
      }

      zippio_log_error(
        $errorContext,
        'invalid x-record-uuid header',
        $result['code'],
        $result['correlation_id'] ?? null
      );

      return false;
    }

    if ($this->is_valid_record_uuid($supplied_uuid)) {
      return $supplied_uuid;
    }

    zippio_log_error(
      $errorContext,
      $errorMessage,
      $result['code'],
      $result['correlation_id'] ?? null
    );

    return false;
  }

  private function is_valid_record_uuid(string $uuid): bool {
    return (bool) preg_match('/^[a-f0-9-]{36}$/i', $uuid);
  }
}
