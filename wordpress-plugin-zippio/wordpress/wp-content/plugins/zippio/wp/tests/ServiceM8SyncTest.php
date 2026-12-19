<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_ServiceM8_Api_Client;
use Zippio_ServiceM8_Sync;
use Zippio\Tests\Support\ServiceM8_Api_Client_Fake;

/**
 * @covers \Zippio_ServiceM8_Sync
 */
class ServiceM8SyncTest extends TestCase {
  private const CLIENT_UUID = '11111111-1111-1111-1111-111111111111';
  private const RECORD_UUID = '22222222-2222-2222-2222-222222222222';
  private const ATTACHMENT_UUID = '33333333-3333-3333-3333-333333333333';
  private const UPLOAD_UUID = '44444444-4444-4444-4444-444444444444';
  private const NEW_CLIENT_UUID = '55555555-5555-5555-5555-555555555555';
  private const BOOKING_STAFF_UUID = '66666666-6666-6666-6666-666666666666';
  /**
   * @return array<string, mixed>
   */
  private function sample_form(): array {
    return [
      'servicem8' => [
        'job_contact_last' => '[last]',
        'job_contact_first' => '[first]',
        'job_contact_email' => '[email]',
        'job_contact_phone' => '[phone]',
        'job_contact_mobile' => '[mobile]',
        'job_description' => 'Job for [first]',
        'work_completed' => '',
        'job_address' => '[address]',
      ],
    ];
  }

  /**
   * @param array<int, array{path: string, name: string}> $files
   * @return array<string, mixed>
   */
  private function sample_data(array $files = []): array {
    $data = [
      'first' => 'Jane',
      'last' => 'Doe',
      'email' => 'jane@example.com',
      'phone' => '123',
      'mobile' => '456',
      'address' => '1 Main St',
    ];

    if ($files !== []) {
      $data['files'] = $files;
    }

    return $data;
  }

  /**
   * @param array{fail_upload_attachment?: bool} $options
  */
  private function create_mock_client(array $options = []): ServiceM8_Api_Client_Fake {
    $fail_upload_attachment = $options['fail_upload_attachment'] ?? false;
    if (isset($options['fail_create_attachment']) && $options['fail_create_attachment']) {
      $fail_upload_attachment = true;
    }

    $client = new ServiceM8_Api_Client_Fake();
    $client->set_is_authenticated(true);
    $client->set_search_filter("name eq 'Jane Doe'");
    $client->set_request_handler(
      function (string $method, string $endpoint, $body = null, array $request_options = []) use (
        $fail_upload_attachment
      ) {
        if (str_starts_with($endpoint, 'company.json') && $method === 'GET') {
          return [
            'response' => ['headers' => []],
            'code' => 200,
            'body' => wp_json_encode([['uuid' => self::CLIENT_UUID]]) ?? '[]',
          ];
        }

        if ($endpoint === 'attachment.json' && $method === 'POST') {
          if ($fail_upload_attachment) {
            return false;
          }

          return [
            'response' => ['headers' => ['x-record-uuid' => self::ATTACHMENT_UUID]],
            'code' => 201,
            'body' => '',
          ];
        }

        return [
          'response' => ['headers' => ['x-record-uuid' => self::RECORD_UUID]],
          'code' => 200,
          'body' => '',
        ];
      }
    );
    $client->set_extract_uuid_handler(
      static function (array $result) {
        if (isset($result['response']['headers']['x-record-uuid'])) {
          return $result['response']['headers']['x-record-uuid'];
        }

        return null;
      }
    );

    return $client;
  }

  private function create_temp_upload_file(): string {
    $path = tempnam(sys_get_temp_dir(), 'zippio_sm8_');
    $this->assertNotFalse($path);
    file_put_contents($path, 'test attachment content');

    return $path;
  }

  public function test_sync_returns_false_when_create_attachment_fails(): void {
    $file_path = $this->create_temp_upload_file();
    $data = $this->sample_data([
      ['path' => $file_path, 'name' => 'report.pdf'],
    ]);
    $sync = new Zippio_ServiceM8_Sync(
      $this->create_mock_client(['fail_create_attachment' => true])
    );

    $this->assertFalse($sync->sync($data, $this->sample_form()));
  }

  public function test_sync_returns_false_when_upload_attachment_fails(): void {
    $file_path = $this->create_temp_upload_file();
    $data = $this->sample_data([
      ['path' => $file_path, 'name' => 'report.pdf'],
    ]);
    $sync = new Zippio_ServiceM8_Sync(
      $this->create_mock_client(['fail_upload_attachment' => true])
    );

    $this->assertFalse($sync->sync($data, $this->sample_form()));
  }

  public function test_sync_returns_true_when_all_attachments_succeed(): void {
    $file_path = $this->create_temp_upload_file();
    $data = $this->sample_data([
      ['path' => $file_path, 'name' => 'report.pdf'],
    ]);
    $sync = new Zippio_ServiceM8_Sync($this->create_mock_client());

    $this->assertTrue($sync->sync($data, $this->sample_form()));
  }

  public function test_sync_returns_true_when_attachment_upload_has_no_record_uuid_header(): void {
    $file_path = $this->create_temp_upload_file();
    $data = $this->sample_data([
      ['path' => $file_path, 'name' => 'report.pdf'],
    ]);

    $client = $this->getMockBuilder(Zippio_ServiceM8_Api_Client::class)
      ->disableOriginalConstructor()
      ->onlyMethods(['is_authenticated', 'request', 'build_client_search_filter', 'extract_record_uuid', 'upload_job_attachment'])
      ->getMock();

    $client->method('is_authenticated')->willReturn(true);
    $client->method('build_client_search_filter')->willReturn("name eq 'Jane Doe'");
    $client->method('extract_record_uuid')->willReturnCallback(
      static function (array $result) {
        if (isset($result['response']['headers']['x-record-uuid'])) {
          return $result['response']['headers']['x-record-uuid'];
        }

        return null;
      }
    );
    $client->method('upload_job_attachment')->willReturn([
      'response' => ['headers' => []],
      'code' => 201,
      'body' => '',
    ]);
    $client->method('request')->willReturnCallback(
      static function (string $method, string $endpoint) {
        if (str_starts_with($endpoint, 'company.json') && $method === 'GET') {
          return [
            'response' => ['headers' => []],
            'code' => 200,
            'body' => wp_json_encode([['uuid' => self::CLIENT_UUID]]) ?? '[]',
          ];
        }

        return [
          'response' => ['headers' => ['x-record-uuid' => self::RECORD_UUID]],
          'code' => 200,
          'body' => '',
        ];
      }
    );

    $sync = new Zippio_ServiceM8_Sync($client);

    $this->assertTrue($sync->sync($data, $this->sample_form()));
  }

  public function test_sync_returns_true_when_job_contact_create_has_no_record_uuid_header(): void {
    $client = $this->getMockBuilder(Zippio_ServiceM8_Api_Client::class)
      ->disableOriginalConstructor()
      ->onlyMethods(['is_authenticated', 'request', 'build_client_search_filter', 'extract_record_uuid'])
      ->getMock();

    $client->method('is_authenticated')->willReturn(true);
    $client->method('build_client_search_filter')->willReturn("name eq 'Jane Doe'");
    $client->method('extract_record_uuid')->willReturnCallback(
      static function (array $result) {
        if (isset($result['response']['headers']['x-record-uuid'])) {
          return $result['response']['headers']['x-record-uuid'];
        }

        return null;
      }
    );
    $client->method('request')->willReturnCallback(
      static function (string $method, string $endpoint) {
        if (str_starts_with($endpoint, 'company.json') && $method === 'GET') {
          return [
            'response' => ['headers' => []],
            'code' => 200,
            'body' => wp_json_encode([['uuid' => self::CLIENT_UUID]]) ?? '[]',
          ];
        }

        if ($endpoint === 'jobcontact.json' && $method === 'POST') {
          return [
            'response' => ['headers' => []],
            'code' => 200,
            'body' => '',
          ];
        }

        return [
          'response' => ['headers' => ['x-record-uuid' => self::RECORD_UUID]],
          'code' => 200,
          'body' => '',
        ];
      }
    );

    $sync = new Zippio_ServiceM8_Sync($client);

    $this->assertTrue($sync->sync($this->sample_data(), $this->sample_form()));
  }

  public function test_sync_returns_true_when_job_activity_create_has_no_record_uuid_header(): void {
    $client = $this->getMockBuilder(Zippio_ServiceM8_Api_Client::class)
      ->disableOriginalConstructor()
      ->onlyMethods(['is_authenticated', 'request', 'build_client_search_filter', 'extract_record_uuid'])
      ->getMock();

    $client->method('is_authenticated')->willReturn(true);
    $client->method('build_client_search_filter')->willReturn("name eq 'Jane Doe'");
    $client->method('extract_record_uuid')->willReturnCallback(
      static function (array $result) {
        if (isset($result['response']['headers']['x-record-uuid'])) {
          return $result['response']['headers']['x-record-uuid'];
        }

        return null;
      }
    );
    $client->method('request')->willReturnCallback(
      static function (string $method, string $endpoint) {
        if (str_starts_with($endpoint, 'company.json') && $method === 'GET') {
          return [
            'response' => ['headers' => []],
            'code' => 200,
            'body' => wp_json_encode([['uuid' => self::CLIENT_UUID]]) ?? '[]',
          ];
        }

        if ($endpoint === 'jobactivity.json' && $method === 'POST') {
          return [
            'response' => ['headers' => []],
            'code' => 200,
            'body' => '',
          ];
        }

        return [
          'response' => ['headers' => ['x-record-uuid' => self::RECORD_UUID]],
          'code' => 200,
          'body' => '',
        ];
      }
    );

    $sync = new Zippio_ServiceM8_Sync($client);

    $this->assertTrue($sync->sync($this->sample_data(), $this->sample_form()));
  }

  public function test_sync_returns_true_when_job_create_has_no_record_uuid_header(): void {
    $job_payloads = [];

    $client = $this->getMockBuilder(Zippio_ServiceM8_Api_Client::class)
      ->disableOriginalConstructor()
      ->onlyMethods(['is_authenticated', 'request', 'build_client_search_filter', 'extract_record_uuid'])
      ->getMock();

    $client->method('is_authenticated')->willReturn(true);
    $client->method('build_client_search_filter')->willReturn("name eq 'Jane Doe'");
    $client->method('extract_record_uuid')->willReturn(null);
    $client->method('request')->willReturnCallback(
      static function (string $method, string $endpoint, $body = null) use (&$job_payloads) {
        if (str_starts_with($endpoint, 'company.json') && $method === 'GET') {
          return [
            'response' => ['headers' => []],
            'code' => 200,
            'body' => wp_json_encode([['uuid' => self::CLIENT_UUID]]) ?? '[]',
          ];
        }

        if ($endpoint === 'job.json' && $method === 'POST' && is_array($body)) {
          $job_payloads[] = $body;

          return [
            'response' => ['headers' => []],
            'code' => 200,
            'body' => wp_json_encode(['errorCode' => '0', 'message' => 'OK']) ?? '',
          ];
        }

        return [
          'response' => ['headers' => []],
          'code' => 200,
          'body' => '',
        ];
      }
    );

    $sync = new Zippio_ServiceM8_Sync($client);

    $this->assertTrue($sync->sync($this->sample_data(), $this->sample_form()));
    $this->assertCount(1, $job_payloads);
    $this->assertArrayHasKey('uuid', $job_payloads[0]);
    $this->assertMatchesRegularExpression(
      '/^[a-f0-9-]{36}$/i',
      (string) $job_payloads[0]['uuid']
    );
  }

  public function test_sync_returns_true_when_job_activity_create_fails(): void {
    $client = $this->getMockBuilder(Zippio_ServiceM8_Api_Client::class)
      ->disableOriginalConstructor()
      ->onlyMethods(['is_authenticated', 'request', 'build_client_search_filter', 'extract_record_uuid'])
      ->getMock();

    $client->method('is_authenticated')->willReturn(true);
    $client->method('build_client_search_filter')->willReturn("name eq 'Jane Doe'");
    $client->method('extract_record_uuid')->willReturn(self::RECORD_UUID);
    $client->method('request')->willReturnCallback(
      static function (string $method, string $endpoint) {
        if (str_starts_with($endpoint, 'company.json') && $method === 'GET') {
          return [
            'response' => ['headers' => []],
            'code' => 200,
            'body' => wp_json_encode([['uuid' => self::CLIENT_UUID]]) ?? '[]',
          ];
        }

        if ($endpoint === 'jobactivity.json' && $method === 'POST') {
          return false;
        }

        return [
          'response' => ['headers' => ['x-record-uuid' => self::RECORD_UUID]],
          'code' => 200,
          'body' => '',
        ];
      }
    );

    $sync = new Zippio_ServiceM8_Sync($client);

    $this->assertTrue($sync->sync($this->sample_data(), $this->sample_form()));
  }

  public function test_sync_skips_empty_job_contacts(): void {
    $job_contact_payloads = [];

    $client = $this->getMockBuilder(Zippio_ServiceM8_Api_Client::class)
      ->disableOriginalConstructor()
      ->onlyMethods(['is_authenticated', 'request', 'build_client_search_filter', 'extract_record_uuid'])
      ->getMock();

    $client->method('is_authenticated')->willReturn(true);
    $client->method('build_client_search_filter')->willReturn(false);
    $client->method('extract_record_uuid')->willReturn(self::RECORD_UUID);
    $client->method('request')->willReturnCallback(
      static function (string $method, string $endpoint, $body = null) use (&$job_contact_payloads) {
        if ($endpoint === 'jobcontact.json' && $method === 'POST' && is_array($body)) {
          $job_contact_payloads[] = $body;
        }

        return [
          'response' => ['headers' => ['x-record-uuid' => self::RECORD_UUID]],
          'code' => 200,
          'body' => '',
        ];
      }
    );

    $sync = new Zippio_ServiceM8_Sync($client);
    $form = $this->sample_form();
    $form['servicem8']['job_contact_first'] = '';
    $form['servicem8']['job_contact_last'] = '';
    $form['servicem8']['job_contact_email'] = '';
    $form['servicem8']['job_contact_phone'] = '';
    $form['servicem8']['job_contact_mobile'] = '';

    $this->assertTrue($sync->sync(['note' => 'Lead without mapped contacts'], $form));
    $this->assertSame([], $job_contact_payloads);
  }

  /**
   * @return array<string, mixed>
   */
  private function sample_form_with_job_schedule(string $job_date, ?string $job_time = null): array {
    $form = $this->sample_form();
    $form['servicem8']['job_date'] = $job_date;
    if ($job_time !== null) {
      $form['servicem8']['job_time'] = $job_time;
    }

    return $form;
  }

  public function test_create_job_uses_parsed_date_not_epoch_for_invalid_date(): void {
    $job_payloads = [];

    $client = $this->getMockBuilder(Zippio_ServiceM8_Api_Client::class)
      ->disableOriginalConstructor()
      ->onlyMethods(['is_authenticated', 'request', 'build_client_search_filter', 'extract_record_uuid'])
      ->getMock();

    $client->method('is_authenticated')->willReturn(true);
    $client->method('build_client_search_filter')->willReturn("name eq 'Jane Doe'");
    $client->method('extract_record_uuid')->willReturn(self::RECORD_UUID);
    $client->method('request')->willReturnCallback(
      static function (string $method, string $endpoint, $body = null) use (&$job_payloads) {
        if ($method === 'POST' && $endpoint === 'job.json' && is_array($body)) {
          $job_payloads[] = $body;
        }

        return [
          'response' => ['headers' => ['x-record-uuid' => self::RECORD_UUID]],
          'code' => 200,
          'body' => '',
        ];
      }
    );

    $sync = new Zippio_ServiceM8_Sync($client);
    $data = $this->sample_data();
    $data['job_date'] = 'not-a-real-date';
    $this->assertTrue($sync->sync($data, $this->sample_form_with_job_schedule('[job_date]')));

    $this->assertCount(1, $job_payloads);
    $this->assertArrayHasKey('date', $job_payloads[0]);
    $this->assertStringNotContainsString('1970-01-01', (string) $job_payloads[0]['date']);
  }

  public function test_create_job_formats_date_in_site_timezone(): void {
    zippio_test_set_option('timezone_string', 'Pacific/Auckland');

    $job_payloads = [];

    $client = $this->getMockBuilder(Zippio_ServiceM8_Api_Client::class)
      ->disableOriginalConstructor()
      ->onlyMethods(['is_authenticated', 'request', 'build_client_search_filter', 'extract_record_uuid'])
      ->getMock();

    $client->method('is_authenticated')->willReturn(true);
    $client->method('build_client_search_filter')->willReturn("name eq 'Jane Doe'");
    $client->method('extract_record_uuid')->willReturn(self::RECORD_UUID);
    $client->method('request')->willReturnCallback(
      static function (string $method, string $endpoint, $body = null) use (&$job_payloads) {
        if ($method === 'POST' && $endpoint === 'job.json' && is_array($body)) {
          $job_payloads[] = $body;
        }

        return [
          'response' => ['headers' => ['x-record-uuid' => self::RECORD_UUID]],
          'code' => 200,
          'body' => '',
        ];
      }
    );

    $sync = new Zippio_ServiceM8_Sync($client);
    $data = $this->sample_data();
    $data['job_date'] = '15/03/2024';
    $data['job_time'] = '09:30:00';
    $this->assertTrue($sync->sync(
      $data,
      $this->sample_form_with_job_schedule('[job_date]', '[job_time]')
    ));

    $this->assertCount(1, $job_payloads);
    $this->assertSame('2024-03-15T09:30:00', $job_payloads[0]['date']);
  }

  public function test_create_job_activity_uses_hh_mm_submission_time(): void {
    zippio_test_set_option('timezone_string', 'Australia/Melbourne');

    $activity_payloads = [];

    $client = $this->getMockBuilder(Zippio_ServiceM8_Api_Client::class)
      ->disableOriginalConstructor()
      ->onlyMethods(['is_authenticated', 'request', 'build_client_search_filter', 'extract_record_uuid'])
      ->getMock();

    $client->method('is_authenticated')->willReturn(true);
    $client->method('build_client_search_filter')->willReturn("name eq 'Jane Doe'");
    $client->method('extract_record_uuid')->willReturn(self::RECORD_UUID);
    $client->method('request')->willReturnCallback(
      static function (string $method, string $endpoint, $body = null) use (&$activity_payloads) {
        if ($method === 'POST' && $endpoint === 'jobactivity.json' && is_array($body)) {
          $activity_payloads[] = $body;
        }

        return [
          'response' => ['headers' => ['x-record-uuid' => self::RECORD_UUID]],
          'code' => 200,
          'body' => '',
        ];
      }
    );

    $sync = new Zippio_ServiceM8_Sync($client);
    $data = $this->sample_data();
    $data['job_date'] = '09/12/2026';
    $data['job_time'] = '15:00';
    $this->assertTrue($sync->sync(
      $data,
      $this->sample_form_with_job_schedule('[job_date]', '[job_time]')
    ));

    $this->assertCount(1, $activity_payloads);
    $this->assertSame('2026-12-09 15:00:00', $activity_payloads[0]['start_date']);
  }

  public function test_create_job_activity_omits_schedule_for_invalid_date(): void {
    $activity_payloads = [];

    $client = $this->getMockBuilder(Zippio_ServiceM8_Api_Client::class)
      ->disableOriginalConstructor()
      ->onlyMethods(['is_authenticated', 'request', 'build_client_search_filter', 'extract_record_uuid'])
      ->getMock();

    $client->method('is_authenticated')->willReturn(true);
    $client->method('build_client_search_filter')->willReturn("name eq 'Jane Doe'");
    $client->method('extract_record_uuid')->willReturn(self::RECORD_UUID);
    $client->method('request')->willReturnCallback(
      static function (string $method, string $endpoint, $body = null) use (&$activity_payloads) {
        if ($method === 'POST' && $endpoint === 'jobactivity.json' && is_array($body)) {
          $activity_payloads[] = $body;
        }

        return [
          'response' => ['headers' => ['x-record-uuid' => self::RECORD_UUID]],
          'code' => 200,
          'body' => '',
        ];
      }
    );

    $sync = new Zippio_ServiceM8_Sync($client);
    $data = $this->sample_data();
    $data['job_date'] = 'definitely-invalid';
    $this->assertTrue($sync->sync($data, $this->sample_form_with_job_schedule('[job_date]')));

    $this->assertCount(1, $activity_payloads);
    $this->assertArrayNotHasKey('start_date', $activity_payloads[0]);
    $this->assertArrayNotHasKey('end_date', $activity_payloads[0]);
  }

  public function test_create_job_contact_payload_has_single_type_key(): void {
    $job_contact_payloads = [];

    $client = $this->getMockBuilder(Zippio_ServiceM8_Api_Client::class)
      ->disableOriginalConstructor()
      ->onlyMethods(['is_authenticated', 'request', 'build_client_search_filter', 'extract_record_uuid'])
      ->getMock();

    $client->method('is_authenticated')->willReturn(true);
    $client->method('build_client_search_filter')->willReturn("name eq 'Jane Doe'");
    $client->method('extract_record_uuid')->willReturn(self::RECORD_UUID);
    $client->method('request')->willReturnCallback(
      static function (string $method, string $endpoint, $body = null) use (&$job_contact_payloads) {
        if ($method === 'POST' && $endpoint === 'jobcontact.json' && is_array($body)) {
          $job_contact_payloads[] = $body;
        }

        return [
          'response' => ['headers' => ['x-record-uuid' => self::RECORD_UUID]],
          'code' => 200,
          'body' => '',
        ];
      }
    );

    $sync = new Zippio_ServiceM8_Sync($client);
    $this->assertTrue($sync->sync($this->sample_data(), $this->sample_form()));

    $this->assertCount(2, $job_contact_payloads);
    $this->assert_payload_has_single_type_key($job_contact_payloads[0], 'Job Contact');
    $this->assert_payload_has_single_type_key($job_contact_payloads[1], 'Billing Contact');
  }

  /**
   * @param array<string, mixed> $payload
   */
  private function assert_payload_has_single_type_key(array $payload, string $expected_type): void {
    $type_key_count = count(array_filter(
      array_keys($payload),
      static fn(string $key): bool => $key === 'type'
    ));

    $this->assertSame(1, $type_key_count);
    $this->assertSame($expected_type, $payload['type']);
  }


  public function test_sync_returns_false_when_data_empty(): void {
    $sync = new Zippio_ServiceM8_Sync($this->create_mock_client());

    $this->assertFalse($sync->sync([], $this->sample_form()));
  }

  public function test_sync_returns_false_when_not_connected(): void {
    $client = $this->getMockBuilder(Zippio_ServiceM8_Api_Client::class)
      ->disableOriginalConstructor()
      ->onlyMethods(['is_authenticated'])
      ->getMock();
    $client->method('is_authenticated')->willReturn(false);

    $sync = new Zippio_ServiceM8_Sync($client);

    $this->assertFalse($sync->sync($this->sample_data(), $this->sample_form()));
    $this->assertSame('not_connected', Zippio_ServiceM8_Sync::get_last_failure_step());
  }

  public function test_sync_sets_auth_revoked_when_api_returns_auth_failure(): void {
    $client = $this->getMockBuilder(Zippio_ServiceM8_Api_Client::class)
      ->disableOriginalConstructor()
      ->onlyMethods(['is_authenticated', 'request', 'build_client_search_filter'])
      ->getMock();

    $client->method('is_authenticated')->willReturn(true);
    $client->method('build_client_search_filter')->willReturn("name eq 'Jane Doe'");
    $client->method('request')->willReturn([
      'response' => ['headers' => []],
      'code' => 401,
      'body' => 'unauthorized',
      'auth_failed' => true,
    ]);

    $sync = new Zippio_ServiceM8_Sync($client);

    $this->assertFalse($sync->sync($this->sample_data(), $this->sample_form()));
    $this->assertSame('auth_revoked', Zippio_ServiceM8_Sync::get_last_failure_step());
  }

  public function test_sync_creates_client_when_search_returns_no_matches(): void {
    $company_payloads = [];

    $client = $this->getMockBuilder(Zippio_ServiceM8_Api_Client::class)
      ->disableOriginalConstructor()
      ->onlyMethods(['is_authenticated', 'request', 'build_client_search_filter', 'extract_record_uuid'])
      ->getMock();

    $client->method('is_authenticated')->willReturn(true);
    $client->method('build_client_search_filter')->willReturn("name eq 'Jane Doe'");
    $client->method('extract_record_uuid')->willReturnCallback(
      static function (array $result) {
        if (isset($result['response']['headers']['x-record-uuid'])) {
          return $result['response']['headers']['x-record-uuid'];
        }

        return null;
      }
    );
    $client->method('request')->willReturnCallback(
      static function (string $method, string $endpoint, $body = null) use (&$company_payloads) {
        if (str_starts_with($endpoint, 'company.json') && $method === 'GET') {
          return [
            'response' => ['headers' => []],
            'code' => 200,
            'body' => '[]',
          ];
        }

        if ($endpoint === 'company.json' && $method === 'POST' && is_array($body)) {
          $company_payloads[] = $body;

          return [
            'response' => ['headers' => ['x-record-uuid' => self::NEW_CLIENT_UUID]],
            'code' => 200,
            'body' => '',
          ];
        }

        return [
          'response' => ['headers' => ['x-record-uuid' => self::RECORD_UUID]],
          'code' => 200,
          'body' => '',
        ];
      }
    );

    $sync = new Zippio_ServiceM8_Sync($client);

    $this->assertTrue($sync->sync($this->sample_data(), $this->sample_form()));
    $this->assertCount(1, $company_payloads);
    $this->assertSame('Jane Doe', $company_payloads[0]['name']);
  }

  public function test_sync_returns_false_when_client_search_request_fails(): void {
    $client = $this->getMockBuilder(Zippio_ServiceM8_Api_Client::class)
      ->disableOriginalConstructor()
      ->onlyMethods(['is_authenticated', 'request', 'build_client_search_filter'])
      ->getMock();

    $client->method('is_authenticated')->willReturn(true);
    $client->method('build_client_search_filter')->willReturn("name eq 'Jane Doe'");
    $client->method('request')->willReturn(false);

    $sync = new Zippio_ServiceM8_Sync($client);

    $this->assertFalse($sync->sync($this->sample_data(), $this->sample_form()));
  }

  /**
   * @return array<string, mixed>
   */
  private function sample_booking_form(): array {
    $form = $this->sample_form();
    $form['fields'] = [
      ['type' => 'date', 'variable' => 'preferred_date', 'label' => 'Preferred Date'],
      ['type' => 'time', 'variable' => 'preferred_time', 'label' => 'Preferred Time', 'options' => []],
    ];
    $form['servicem8']['enabled'] = true;
    $form['servicem8']['staff_uuid'] = self::BOOKING_STAFF_UUID;
    $form['servicem8']['job_date'] = '[preferred_date]';
    $form['servicem8']['job_time'] = '[preferred_time]';

    return $form;
  }

  /**
   * @return array<string, mixed>
   */
  private function sample_booking_data(): array {
    $data = $this->sample_data();
    $data['preferred_date'] = '15/03/2024';
    $data['preferred_time'] = '09:30:00';

    return $data;
  }

  public function test_booking_sync_job_payload_omits_timed_date(): void {
    zippio_test_configure_active_license();
    zippio_test_set_option('timezone_string', 'Pacific/Auckland');

    $job_payloads = [];

    $client = $this->getMockBuilder(Zippio_ServiceM8_Api_Client::class)
      ->disableOriginalConstructor()
      ->onlyMethods(['is_authenticated', 'request', 'build_client_search_filter', 'extract_record_uuid'])
      ->getMock();

    $client->method('is_authenticated')->willReturn(true);
    $client->method('build_client_search_filter')->willReturn("name eq 'Jane Doe'");
    $client->method('extract_record_uuid')->willReturn(self::RECORD_UUID);
    $client->method('request')->willReturnCallback(
      static function (string $method, string $endpoint, $body = null) use (&$job_payloads) {
        if ($method === 'POST' && $endpoint === 'job.json' && is_array($body)) {
          $job_payloads[] = $body;
        }

        return [
          'response' => ['headers' => ['x-record-uuid' => self::RECORD_UUID]],
          'code' => 200,
          'body' => '',
        ];
      }
    );

    $sync = new Zippio_ServiceM8_Sync($client);
    $this->assertTrue($sync->sync($this->sample_booking_data(), $this->sample_booking_form()));

    $this->assertCount(1, $job_payloads);
    $this->assertArrayNotHasKey('date', $job_payloads[0]);
    $this->assertArrayNotHasKey('created_by_staff_uuid', $job_payloads[0]);
  }

  public function test_booking_sync_omits_timed_job_date_when_field_types_do_not_match_diary_rules(): void {
    zippio_test_configure_active_license();
    zippio_test_set_option('timezone_string', 'Pacific/Auckland');

    $job_payloads = [];

    $client = $this->getMockBuilder(Zippio_ServiceM8_Api_Client::class)
      ->disableOriginalConstructor()
      ->onlyMethods(['is_authenticated', 'request', 'build_client_search_filter', 'extract_record_uuid'])
      ->getMock();

    $client->method('is_authenticated')->willReturn(true);
    $client->method('build_client_search_filter')->willReturn("name eq 'Jane Doe'");
    $client->method('extract_record_uuid')->willReturn(self::RECORD_UUID);
    $client->method('request')->willReturnCallback(
      static function (string $method, string $endpoint, $body = null) use (&$job_payloads) {
        if ($method === 'POST' && $endpoint === 'job.json' && is_array($body)) {
          $job_payloads[] = $body;
        }

        return [
          'response' => ['headers' => ['x-record-uuid' => self::RECORD_UUID]],
          'code' => 200,
          'body' => '',
        ];
      }
    );

    $data = array_merge($this->sample_data(), [
      'appointment_date' => '15/03/2024',
      'appointment_time' => '09:30:00',
    ]);

    $booking_form = $this->sample_form();
    $booking_form['servicem8']['enabled'] = true;
    $booking_form['servicem8']['staff_uuid'] = self::BOOKING_STAFF_UUID;
    $booking_form['servicem8']['job_date'] = '[appointment_date]';
    $booking_form['servicem8']['job_time'] = '[appointment_time]';
    $booking_form['fields'] = [
      ['type' => 'text', 'variable' => 'appointment_date', 'label' => 'Date'],
      ['type' => 'text', 'variable' => 'appointment_time', 'label' => 'Time'],
    ];

    $sync = new Zippio_ServiceM8_Sync($client);
    $this->assertTrue($sync->sync($data, $booking_form));

    $this->assertCount(1, $job_payloads);
    $this->assertArrayNotHasKey('date', $job_payloads[0]);
    $this->assertArrayNotHasKey('created_by_staff_uuid', $job_payloads[0]);
  }

  public function test_booking_sync_activity_includes_schedule(): void {
    zippio_test_configure_active_license();
    zippio_test_set_option('timezone_string', 'Pacific/Auckland');

    $activity_payloads = [];

    $client = $this->getMockBuilder(Zippio_ServiceM8_Api_Client::class)
      ->disableOriginalConstructor()
      ->onlyMethods(['is_authenticated', 'request', 'build_client_search_filter', 'extract_record_uuid'])
      ->getMock();

    $client->method('is_authenticated')->willReturn(true);
    $client->method('build_client_search_filter')->willReturn("name eq 'Jane Doe'");
    $client->method('extract_record_uuid')->willReturn(self::RECORD_UUID);
    $client->method('request')->willReturnCallback(
      static function (string $method, string $endpoint, $body = null) use (&$activity_payloads) {
        if ($method === 'POST' && $endpoint === 'jobactivity.json' && is_array($body)) {
          $activity_payloads[] = $body;
        }

        return [
          'response' => ['headers' => ['x-record-uuid' => self::RECORD_UUID]],
          'code' => 200,
          'body' => '',
        ];
      }
    );

    $sync = new Zippio_ServiceM8_Sync($client);
    $this->assertTrue($sync->sync($this->sample_booking_data(), $this->sample_booking_form()));

    $this->assertCount(1, $activity_payloads);
    $this->assertSame(1, $activity_payloads[0]['activity_was_scheduled']);
    $this->assertSame(self::BOOKING_STAFF_UUID, $activity_payloads[0]['staff_uuid']);
    $this->assertArrayHasKey('start_date', $activity_payloads[0]);
    $this->assertArrayHasKey('end_date', $activity_payloads[0]);
    $this->assertSame('2024-03-15 09:30:00', $activity_payloads[0]['start_date']);
  }

  public function test_booking_sync_fails_when_activity_create_fails(): void {
    zippio_test_configure_active_license();

    $client = $this->getMockBuilder(Zippio_ServiceM8_Api_Client::class)
      ->disableOriginalConstructor()
      ->onlyMethods(['is_authenticated', 'request', 'build_client_search_filter', 'extract_record_uuid'])
      ->getMock();

    $client->method('is_authenticated')->willReturn(true);
    $client->method('build_client_search_filter')->willReturn("name eq 'Jane Doe'");
    $client->method('extract_record_uuid')->willReturn(self::RECORD_UUID);
    $client->method('request')->willReturnCallback(
      static function (string $method, string $endpoint) {
        if (str_starts_with($endpoint, 'company.json') && $method === 'GET') {
          return [
            'response' => ['headers' => []],
            'code' => 200,
            'body' => wp_json_encode([['uuid' => self::CLIENT_UUID]]) ?? '[]',
          ];
        }

        if ($endpoint === 'jobactivity.json' && $method === 'POST') {
          return false;
        }

        return [
          'response' => ['headers' => ['x-record-uuid' => self::RECORD_UUID]],
          'code' => 200,
          'body' => '',
        ];
      }
    );

    $sync = new Zippio_ServiceM8_Sync($client);

    $this->assertFalse($sync->sync($this->sample_booking_data(), $this->sample_booking_form()));
    $this->assertSame('create_job_activity', Zippio_ServiceM8_Sync::get_last_failure_step());
  }

  public function test_sync_returns_false_when_job_create_request_fails(): void {
    $client = $this->getMockBuilder(Zippio_ServiceM8_Api_Client::class)
      ->disableOriginalConstructor()
      ->onlyMethods(['is_authenticated', 'request', 'build_client_search_filter', 'extract_record_uuid'])
      ->getMock();

    $client->method('is_authenticated')->willReturn(true);
    $client->method('build_client_search_filter')->willReturn("name eq 'Jane Doe'");
    $client->method('extract_record_uuid')->willReturn(self::CLIENT_UUID);
    $client->method('request')->willReturnCallback(
      static function (string $method, string $endpoint) {
        if (str_starts_with($endpoint, 'company.json') && $method === 'GET') {
          return [
            'response' => ['headers' => []],
            'code' => 200,
            'body' => wp_json_encode([['uuid' => self::CLIENT_UUID]]) ?? '[]',
          ];
        }

        if ($endpoint === 'job.json' && $method === 'POST') {
          return false;
        }

        return [
          'response' => ['headers' => ['x-record-uuid' => self::RECORD_UUID]],
          'code' => 200,
          'body' => '',
        ];
      }
    );

    $sync = new Zippio_ServiceM8_Sync($client);

    $this->assertFalse($sync->sync($this->sample_data(), $this->sample_form()));
  }

}
