<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_ServiceM8_Api_Client;
use Zippio_ServiceM8_OAuth_Tokens;
use WP_Error;

/**
 * @covers \Zippio_ServiceM8_Api_Client
 */
final class ServiceM8ApiClientTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();
    zippio_test_reset_remote_request();
    Zippio_ServiceM8_Api_Client::reset_last_http_status();
  }

  protected function tearDown(): void {
    zippio_test_reset_remote_request();
    Zippio_ServiceM8_Api_Client::reset_last_http_status();
    parent::tearDown();
  }

  public function test_is_authenticated_returns_false_for_empty_token(): void {
    $client = new Zippio_ServiceM8_Api_Client('');

    $this->assertFalse($client->is_authenticated());
    $this->assertFalse($client->has_api_key());
  }

  public function test_is_authenticated_returns_true_for_non_empty_token(): void {
    $client = new Zippio_ServiceM8_Api_Client('secret-token');

    $this->assertTrue($client->is_authenticated());
    $this->assertTrue($client->has_api_key());
  }

  public function test_build_client_search_filter_escapes_odata_and_joins_names(): void {
    $client = new Zippio_ServiceM8_Api_Client('token');

    $this->assertSame("name eq 'Jane O''Brien'", $client->build_client_search_filter('Jane', "O'Brien"));
  }

  public function test_build_client_search_filter_returns_false_when_names_empty(): void {
    $client = new Zippio_ServiceM8_Api_Client('token');

    $this->assertFalse($client->build_client_search_filter('', ''));
  }

  public function test_request_disables_redirects_and_sends_bearer_token(): void {
    zippio_test_set_remote_request_response([
      'body' => '{"ok":true}',
      'response' => ['code' => 200],
      'headers' => [],
    ]);

    $client = new Zippio_ServiceM8_Api_Client('access-token-123');
    $result = $client->request('GET', 'staff.json');

    $this->assertIsArray($result);
    $request = zippio_test_get_last_remote_request();
    $this->assertNotNull($request);
    $this->assertSame('https://api.servicem8.com/api_1.0/staff.json', $request['url']);
    $this->assertSame(0, $request['args']['redirection']);
    $this->assertSame('Bearer access-token-123', $request['args']['headers']['Authorization']);
    $this->assertArrayNotHasKey('X-API-Key', $request['args']['headers']);
  }

  public function test_request_returns_false_on_wp_error(): void {
    zippio_test_set_remote_request_response(new WP_Error('http_error', 'connection failed'));

    $client = new Zippio_ServiceM8_Api_Client('token');

    $this->assertFalse($client->request('GET', 'staff.json'));
  }

  public function test_request_returns_false_on_non_success_status(): void {
    zippio_test_set_remote_request_response([
      'body' => 'error',
      'response' => ['code' => 500],
      'headers' => [],
    ]);

    $client = new Zippio_ServiceM8_Api_Client('token');

    $this->assertFalse($client->request('GET', 'staff.json'));
  }

  public function test_request_returns_structured_auth_failure_on_401(): void {
    zippio_test_set_remote_request_response([
      'body' => 'unauthorized',
      'response' => ['code' => 401],
      'headers' => [],
    ]);

    $client = new Zippio_ServiceM8_Api_Client('token');
    $result = $client->request('GET', 'staff.json');

    $this->assertIsArray($result);
    $this->assertSame(401, $result['code']);
    $this->assertTrue($result['auth_failed']);
    $this->assertArrayHasKey('correlation_id', $result);
    $this->assertTrue(Zippio_ServiceM8_Api_Client::is_failed_response($result));
  }

  public function test_request_returns_structured_auth_failure_on_403(): void {
    zippio_test_set_remote_request_response([
      'body' => 'forbidden',
      'response' => ['code' => 403],
      'headers' => [],
    ]);

    $client = new Zippio_ServiceM8_Api_Client('token');
    $result = $client->request('GET', 'staff.json');

    $this->assertIsArray($result);
    $this->assertSame(403, $result['code']);
    $this->assertTrue($result['auth_failed']);
    $this->assertTrue(Zippio_ServiceM8_Api_Client::is_failed_response($result));
  }

  public function test_upload_job_attachment_sends_multipart_request_with_file_field(): void {
    $upload_dir = zippio_create_submission_upload_dir();
    $file_path = trailingslashit($upload_dir).'stored.pdf';
    file_put_contents($file_path, '%PDF-1.4 test');

    zippio_test_set_remote_request_response([
      'body' => '{"uuid":"11111111-1111-1111-1111-111111111111"}',
      'response' => ['code' => 201],
      'headers' => [],
    ]);

    $client = new Zippio_ServiceM8_Api_Client('token');
    $result = $client->upload_job_attachment(
      '22222222-2222-2222-2222-222222222222',
      $file_path,
      'Invoice.pdf',
    );

    $this->assertIsArray($result);
    $request = zippio_test_get_last_remote_request();
    $this->assertNotNull($request);
    $this->assertSame('https://api.servicem8.com/api_1.0/attachment.json', $request['url']);
    $this->assertStringContainsString('multipart/form-data; boundary=', $request['args']['headers']['Content-Type']);
    $this->assertStringContainsString('Content-Disposition: form-data; name="file"', $request['args']['body']);
    $this->assertStringContainsString('filename="stored.pdf"', $request['args']['body']);
    $this->assertStringContainsString('%PDF-1.4 test', $request['args']['body']);
    $this->assertStringContainsString('related_object_uuid', $request['args']['body']);

    zippio_delete_submission_upload_dir($upload_dir);
  }

  public function test_request_returns_body_and_correlation_id_on_success(): void {
    zippio_test_set_remote_request_response([
      'body' => '[{"uuid":"abc"}]',
      'response' => ['code' => 201],
      'headers' => [],
    ]);

    $client = new Zippio_ServiceM8_Api_Client('token');
    $result = $client->request('POST', 'job.json', ['active' => 1]);

    $this->assertIsArray($result);
    $this->assertSame(201, $result['code']);
    $this->assertSame('[{"uuid":"abc"}]', $result['body']);
    $this->assertArrayHasKey('correlation_id', $result);
    $this->assertNotSame('', $result['correlation_id']);
    $this->assertFalse(Zippio_ServiceM8_Api_Client::is_failed_response($result));
  }

  public function test_extract_record_uuid_reads_header_from_response(): void {
    $client = new Zippio_ServiceM8_Api_Client('token');
    $uuid = $client->extract_record_uuid([
      'response' => [
        'headers' => ['x-record-uuid' => '11111111-1111-1111-1111-111111111111'],
      ],
      'code' => 200,
      'body' => '',
    ]);

    $this->assertSame('11111111-1111-1111-1111-111111111111', $uuid);
  }

  public function test_extract_record_uuid_reads_header_from_wp_remote_response_shape(): void {
    $client = new Zippio_ServiceM8_Api_Client('token');
    $uuid = $client->extract_record_uuid([
      'response' => [
        'body' => '',
        'response' => ['code' => 201, 'message' => 'Created'],
        'headers' => ['X-Record-Uuid' => '22222222-2222-2222-2222-222222222222'],
      ],
      'code' => 201,
      'body' => '',
    ]);

    $this->assertSame('22222222-2222-2222-2222-222222222222', $uuid);
  }

  public function test_extract_record_uuid_returns_null_when_header_missing(): void {
    $client = new Zippio_ServiceM8_Api_Client('token');

    $this->assertNull($client->extract_record_uuid([
      'response' => ['headers' => []],
      'code' => 200,
      'body' => '',
    ]));
  }

  public function test_get_categories_decodes_json_body(): void {
    zippio_test_set_remote_request_response([
      'body' => '[{"uuid":"cat-1","name":"Install"}]',
      'response' => ['code' => 200],
      'headers' => [],
    ]);

    $client = new Zippio_ServiceM8_Api_Client('token');
    $categories = $client->get_categories();

    $this->assertSame([['uuid' => 'cat-1', 'name' => 'Install']], $categories);
  }

  public function test_get_staffs_returns_false_when_request_fails(): void {
    zippio_test_set_remote_request_response(new WP_Error('http_error', 'failed'));

    $client = new Zippio_ServiceM8_Api_Client('token');

    $this->assertFalse($client->get_staffs());
  }

  public function test_get_staffs_returns_false_on_auth_failure(): void {
    zippio_test_set_remote_request_response([
      'body' => 'unauthorized',
      'response' => ['code' => 401],
      'headers' => [],
    ]);

    $client = new Zippio_ServiceM8_Api_Client('token');

    $this->assertFalse($client->get_staffs());
  }

  public function test_get_staffs_records_http_status_on_payment_required(): void {
    zippio_test_set_remote_request_response([
      'body' => '{"errorCode":402,"message":"Account trial has expired. Please select an account plan and try again."}',
      'response' => ['code' => 402],
      'headers' => [],
    ]);

    $client = new Zippio_ServiceM8_Api_Client('token');

    $this->assertFalse($client->get_staffs());
    $this->assertSame(402, Zippio_ServiceM8_Api_Client::get_last_http_status());
  }

  public function test_ajax_error_message_surfaces_payment_required_after_402(): void {
    zippio_test_configure_active_license();

    $tokens = new Zippio_ServiceM8_OAuth_Tokens();
    $tokens->store_tokens([
      'access_token' => 'access',
      'refresh_token' => 'refresh',
      'expires_at' => time() + 3600,
      'scope' => 'read_staff',
    ]);

    zippio_test_set_remote_request_response([
      'body' => '{"errorCode":402,"message":"Account trial has expired."}',
      'response' => ['code' => 402],
      'headers' => [],
    ]);

    $client = new Zippio_ServiceM8_Api_Client('access');
    $client->get_staffs();

    $message = zippio_servicem8_ajax_error_message('servicem8_load_staffs');

    $this->assertSame(
      zippio_user_error_message('servicem8_payment_required'),
      $message,
    );
  }

  public function test_request_marks_disconnected_when_auth_retry_still_fails(): void {
    zippio_test_reset_options();

    $tokens = new Zippio_ServiceM8_OAuth_Tokens();
    $tokens->store_tokens([
      'access_token' => 'access',
      'refresh_token' => 'refresh',
      'expires_at' => time() + 3600,
      'scope' => 'read_staff',
    ]);

    $refresher = $this->getMockBuilder(\Zippio_ServiceM8_Token_Refresher::class)
      ->disableOriginalConstructor()
      ->onlyMethods(['get_valid_access_token', 'refresh_tokens'])
      ->getMock();
    $refresher->method('get_valid_access_token')->willReturn('access-token');
    $refresher->method('refresh_tokens')->willReturn(true);

    zippio_test_set_remote_request_response([
      'body' => 'unauthorized',
      'response' => ['code' => 401],
      'headers' => [],
    ]);

    $client = new Zippio_ServiceM8_Api_Client('', $refresher);
    $result = $client->request('GET', 'staff.json');

    $this->assertIsArray($result);
    $this->assertTrue($result['auth_failed']);
    $this->assertFalse($tokens->is_connected());

    $stored = get_option(Zippio_ServiceM8_OAuth_Tokens::OPTION_KEY, []);
    $this->assertSame('disconnected', $stored['status']);
    $this->assertSame('revoked', $stored['last_error']);
  }
}
