<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * ServiceM8 HTTP API client.
 * API documentation: https://developer.servicem8.com/reference
 */
class Zippio_ServiceM8_Api_Client {
  private static ?int $last_http_status = null;

  private string $access_token;

  private ?Zippio_ServiceM8_Token_Refresher $refresher;

  private string $api_url = 'https://api.servicem8.com/api_1.0/';

  public static function get_last_http_status(): ?int {
    return self::$last_http_status;
  }

  public static function reset_last_http_status(): void {
    self::$last_http_status = null;
  }

  public function __construct(
    string $access_token = '',
    ?Zippio_ServiceM8_Token_Refresher $refresher = null,
  ) {
    $this->access_token = $access_token;
    $this->refresher = $refresher;
  }

  public function is_authenticated(): bool {
    return $this->resolve_access_token() !== '';
  }

  /**
   * @deprecated Use is_authenticated().
   */
  public function has_api_key(): bool {
    return $this->is_authenticated();
  }

  public function get_categories() {
    $result = $this->request('GET', 'category.json');
    if (self::is_failed_response($result)) {
      return false;
    }

    return json_decode($result['body'], true);
  }

  public function get_staffs() {
    $result = $this->request('GET', 'staff.json');
    if (self::is_failed_response($result)) {
      return false;
    }

    return json_decode($result['body'], true);
  }

  /**
   * Build OData filter for company search by contact name.
   */
  public function build_client_search_filter(string $first, string $last): string|false {
    $last = zippio_escape_odata_string($last);
    $first = zippio_escape_odata_string($first);

    $name = [];
    if (!empty($first)) {
      $name[] = $first;
    }
    if (!empty($last)) {
      $name[] = $last;
    }

    if (empty($name)) {
      return false;
    }

    return "name eq '".implode(' ', $name)."'";
  }

  /**
   * Upload a job attachment in one multipart request (ServiceM8 recommended workflow).
   *
   * @param array{timeout?: int, error_context?: string} $options
   * @return array{response: array, code: int, body: string, correlation_id?: string, auth_failed?: bool}|false
   */
  public function upload_job_attachment(
    string $job_uuid,
    string $file_path,
    string $attachment_name,
    array $options = [],
  ) {
    $file_basename = basename($file_path);

    if (!is_readable($file_path)) {
      zippio_log_error(
        'servicem8_attachment',
        'attachment_upload file unreadable: '.$file_basename
      );

      return false;
    }

    $file_content = file_get_contents($file_path);
    if ($file_content === false || $file_content === '') {
      zippio_log_error(
        'servicem8_attachment',
        'attachment_upload file empty: '.$file_basename
      );

      return false;
    }

    $checked = wp_check_filetype_and_ext($file_path, $file_basename, zippio_get_allowed_upload_mimes());
    $mime_type = is_string($checked['type'] ?? null) && $checked['type'] !== ''
      ? $checked['type']
      : 'application/octet-stream';

    $record_uuid = wp_generate_uuid4();
    $multipart = $this->build_multipart_body([
      'related_object' => 'job',
      'related_object_uuid' => $job_uuid,
      'attachment_name' => $attachment_name,
      'uuid' => $record_uuid,
    ], [
      'file' => [
        'filename' => $file_basename,
        'mime' => $mime_type,
        'contents' => $file_content,
      ],
    ]);

    return $this->request_multipart('POST', 'attachment.json', $multipart, $options);
  }

  /**
   * @param array{timeout?: int, error_context?: string, auth_retry?: bool} $options
   * @return array{response: array, code: int, body: string, correlation_id?: string, auth_failed?: bool}|false
   */
  private function request_multipart(string $method, string $endpoint, array $multipart, array $options = []) {
    $access_token = $this->resolve_access_token();
    if ($access_token === '') {
      zippio_log_error('servicem8_api_request', 'missing access token');

      return false;
    }

    $result = $this->send_multipart_request($method, $endpoint, $multipart, $options, $access_token);
    if ($result === false) {
      return false;
    }

    if (($result['code'] ?? 0) >= 200 && ($result['code'] ?? 0) < 300) {
      return $result;
    }

    if (
      ($result['code'] ?? 0) === 401
      && $this->refresher !== null
      && empty($options['auth_retry'])
      && $this->refresher->refresh_tokens()
    ) {
      $retry_token = $this->resolve_access_token();
      if ($retry_token === '') {
        return false;
      }

      $options['auth_retry'] = true;

      return $this->request_multipart($method, $endpoint, $multipart, $options);
    }

    $error_context = $options['error_context'] ?? 'servicem8_api_response';
    zippio_log_error(
      $error_context,
      'request failed',
      (int) ($result['code'] ?? 0),
      $result['correlation_id'] ?? null,
    );

    if (($result['code'] ?? 0) === 401 || ($result['code'] ?? 0) === 403) {
      if ($this->refresher !== null && !empty($options['auth_retry'])) {
        $this->mark_disconnected_after_auth_failure();
      }

      return [
        'response' => $result['response'],
        'code' => $result['code'],
        'body' => $result['body'],
        'correlation_id' => $result['correlation_id'] ?? null,
        'auth_failed' => true,
      ];
    }

    return false;
  }

  /**
   * @param array<string, string> $fields
   * @param array<string, array{filename: string, mime: string, contents: string}> $files
   * @return array{body: string, boundary: string}
   */
  private function build_multipart_body(array $fields, array $files): array {
    $boundary = 'zippio_'.wp_generate_password(24, false);

    $body = '';
    foreach ($fields as $name => $value) {
      $body .= '--'.$boundary."\r\n";
      $body .= 'Content-Disposition: form-data; name="'.$name."\"\r\n\r\n";
      $body .= $value."\r\n";
    }

    foreach ($files as $name => $file) {
      $body .= '--'.$boundary."\r\n";
      $body .= 'Content-Disposition: form-data; name="'.$name.'"; filename="'.$file['filename']."\"\r\n";
      $body .= 'Content-Type: '.$file['mime']."\r\n\r\n";
      $body .= $file['contents']."\r\n";
    }

    $body .= '--'.$boundary."--\r\n";

    return [
      'body' => $body,
      'boundary' => $boundary,
    ];
  }

  /**
   * @param array{body: string, boundary: string} $multipart
   * @param array{timeout?: int} $options
   * @return array{response: array, code: int, body: string, correlation_id?: string}|false
   */
  private function send_multipart_request(
    string $method,
    string $endpoint,
    array $multipart,
    array $options,
    string $access_token,
  ) {
    $url = $this->api_url.ltrim($endpoint, '/');
    $correlation_id = zippio_generate_correlation_id();
    $args = [
      'method' => $method,
      'redirection' => 0,
      'body' => $multipart['body'],
      'headers' => [
        'Authorization' => 'Bearer '.$access_token,
        'Accept' => 'application/json',
        'Content-Type' => 'multipart/form-data; boundary='.$multipart['boundary'],
      ],
    ];

    if (isset($options['timeout'])) {
      $args['timeout'] = $options['timeout'];
    }

    $response = wp_remote_request($url, $args);

    if (is_wp_error($response)) {
      zippio_log_error('servicem8_api_request', 'request failed', null, $correlation_id);

      return false;
    }

    $response_code = wp_remote_retrieve_response_code($response);
    $response_body = wp_remote_retrieve_body($response);

    if ($response_code >= 200 && $response_code < 300) {
      return [
        'response' => $response,
        'code' => $response_code,
        'body' => $response_body,
        'correlation_id' => $correlation_id,
      ];
    }

    return [
      'response' => $response,
      'code' => $response_code,
      'body' => $response_body,
      'correlation_id' => $correlation_id,
    ];
  }

  /**
   * @param array|string|null $body
   * @param array{timeout?: int, error_context?: string} $options
   * @return array{response: array, code: int, body: string, correlation_id?: string, auth_failed?: bool}|false
   */
  public function request(string $method, string $endpoint, $body = null, array $options = []) {
    self::reset_last_http_status();

    $access_token = $this->resolve_access_token();
    if ($access_token === '') {
      zippio_log_error('servicem8_api_request', 'missing access token');
      return false;
    }

    $result = $this->send_request($method, $endpoint, $body, $options, $access_token);
    if ($result === false) {
      return false;
    }

    if (($result['code'] ?? 0) >= 200 && ($result['code'] ?? 0) < 300) {
      return $result;
    }

    self::record_http_status((int) ($result['code'] ?? 0));

    if (
      ($result['code'] ?? 0) === 401
      && $this->refresher !== null
      && empty($options['auth_retry'])
      && $this->refresher->refresh_tokens()
    ) {
      $retry_token = $this->resolve_access_token();
      if ($retry_token === '') {
        return false;
      }

      $options['auth_retry'] = true;

      return $this->request($method, $endpoint, $body, $options);
    }

    $error_context = $options['error_context'] ?? 'servicem8_api_response';
    zippio_log_error(
      $error_context,
      'request failed',
      (int) ($result['code'] ?? 0),
      $result['correlation_id'] ?? null,
    );

    if (($result['code'] ?? 0) === 401 || ($result['code'] ?? 0) === 403) {
      if ($this->refresher !== null && !empty($options['auth_retry'])) {
        $this->mark_disconnected_after_auth_failure();
      }

      return [
        'response' => $result['response'],
        'code' => $result['code'],
        'body' => $result['body'],
        'correlation_id' => $result['correlation_id'] ?? null,
        'auth_failed' => true,
      ];
    }

    return false;
  }

  /**
   * @param array|string|null $body
   * @param array{timeout?: int, error_context?: string, auth_retry?: bool} $options
   * @return array{response: array, code: int, body: string, correlation_id?: string}|false
   */
  private function send_request(string $method, string $endpoint, $body, array $options, string $access_token) {
    $url = $this->api_url.ltrim($endpoint, '/');
    $correlation_id = zippio_generate_correlation_id();
    $args = [
      'method' => $method,
      'redirection' => 0,
      'headers' => [
        'Authorization' => 'Bearer '.$access_token,
        'Accept' => 'application/json',
        'Content-Type' => 'application/json',
      ],
    ];

    if (isset($options['timeout'])) {
      $args['timeout'] = $options['timeout'];
    }

    if ($body !== null) {
      if (is_array($body)) {
        $args['body'] = json_encode($body);
      } else {
        $args['body'] = $body;
        $args['headers']['Content-Type'] = 'application/octet-stream';
      }
    }

    $response = wp_remote_request($url, $args);

    if (is_wp_error($response)) {
      zippio_log_error('servicem8_api_request', 'request failed', null, $correlation_id);
      return false;
    }

    $response_code = wp_remote_retrieve_response_code($response);
    $response_body = wp_remote_retrieve_body($response);

    if ($response_code >= 200 && $response_code < 300) {
      return [
        'response' => $response,
        'code' => $response_code,
        'body' => $response_body,
        'correlation_id' => $correlation_id,
      ];
    }

    return [
      'response' => $response,
      'code' => $response_code,
      'body' => $response_body,
      'correlation_id' => $correlation_id,
    ];
  }

  private function resolve_access_token(): string {
    if ($this->refresher !== null) {
      return $this->refresher->get_valid_access_token();
    }

    return $this->access_token;
  }

  private function mark_disconnected_after_auth_failure(): void {
    (new Zippio_ServiceM8_OAuth_Tokens())->mark_disconnected('revoked');
  }

  /**
   * @param array{response: array, code: int, body: string, auth_failed?: bool}|false $result
   */
  public static function is_failed_response($result): bool {
    if ($result === false) {
      return true;
    }

    return is_array($result) && !empty($result['auth_failed']);
  }

  /**
   * @param array{response: array, code: int, body: string} $result
   */
  public function extract_record_uuid(array $result): ?string {
    $response = $result['response'] ?? null;
    if (!is_array($response)) {
      return null;
    }

    $header = wp_remote_retrieve_header($response, 'x-record-uuid');
    if ($header === '' || $header === []) {
      return null;
    }

    if (is_array($header)) {
      $header = $header[0] ?? '';
    }

    return is_string($header) && $header !== '' ? $header : null;
  }

  private static function record_http_status(int $status_code): void {
    if ($status_code > 0) {
      self::$last_http_status = $status_code;
    }
  }
}
