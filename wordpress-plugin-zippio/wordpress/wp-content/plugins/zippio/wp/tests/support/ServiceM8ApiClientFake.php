<?php

declare(strict_types=1);

namespace Zippio\Tests\Support;

/**
 * Configurable fake ServiceM8 API client for sync and integration tests.
 */
final class ServiceM8_Api_Client_Fake extends \Zippio_ServiceM8_Api_Client {
  private bool $authenticated = true;

  private string|false $search_filter = '';

  /** @var callable|null */
  private $request_handler;

  /** @var callable|null */
  private $extract_uuid_handler;

  /** @var list<array{method: string, endpoint: string}> */
  public array $requests = [];

  public function __construct(string $access_token = 'test-access-token') {
    parent::__construct($access_token);
  }

  public function set_is_authenticated(bool $authenticated): self {
    $this->authenticated = $authenticated;

    return $this;
  }

  public function set_has_api_key(bool $has_api_key): self {
    return $this->set_is_authenticated($has_api_key);
  }

  public function set_search_filter(string|false $search_filter): self {
    $this->search_filter = $search_filter;

    return $this;
  }

  public function set_request_handler(callable $handler): self {
    $this->request_handler = $handler;

    return $this;
  }

  public function set_extract_uuid_handler(callable $handler): self {
    $this->extract_uuid_handler = $handler;

    return $this;
  }

  public function is_authenticated(): bool {
    return $this->authenticated;
  }

  public function build_client_search_filter(string $first, string $last): string|false {
    if ($this->search_filter !== '') {
      return $this->search_filter;
    }

    return parent::build_client_search_filter($first, $last);
  }

  public function request(string $method, string $endpoint, $body = null, array $options = []) {
    $this->requests[] = ['method' => $method, 'endpoint' => $endpoint];

    if ($this->request_handler !== null) {
      return ($this->request_handler)($method, $endpoint, $body, $options);
    }

    return false;
  }

  public function reset_requests(): void {
    $this->requests = [];
  }

  public function upload_job_attachment(
    string $job_uuid,
    string $file_path,
    string $attachment_name,
    array $options = [],
  ) {
    if ($this->request_handler !== null) {
      return ($this->request_handler)('POST', 'attachment.json', null, $options);
    }

    return parent::upload_job_attachment($job_uuid, $file_path, $attachment_name, $options);
  }

  public function extract_record_uuid(array $result): ?string {
    if ($this->extract_uuid_handler !== null) {
      return ($this->extract_uuid_handler)($result);
    }

    return parent::extract_record_uuid($result);
  }
}
