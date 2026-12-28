<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ZiaOperatorServiceM8Client
{
  public function __construct(
    private readonly ZiaServiceM8OAuthService $oauthService,
  ) {}

  /**
   * @param  array<string, mixed>|null  $body
   * @return array{ok: bool, status: int, body: string, headers: array<string, mixed>, data: mixed}
   */
  public function request(string $method, string $endpoint, ?array $body = null, int $timeout = 15): array
  {
    $token = $this->oauthService->accessToken();
    if (! is_string($token) || $token === '') {
      return $this->failedResult(401, 'ServiceM8 operator connection is not available.');
    }

    $url = $this->apiBase().ltrim($endpoint, '/');
    $client = Http::timeout($timeout)
      ->withToken($token)
      ->acceptJson()
      ->asJson();

    /** @var Response $response */
    $response = $body === null
      ? $client->send($method, $url)
      : $client->send($method, $url, ['json' => $body]);

    $decoded = json_decode($response->body(), true);

    return [
      'ok' => $response->successful(),
      'status' => $response->status(),
      'body' => $response->body(),
      'headers' => $response->headers(),
      'data' => $decoded,
    ];
  }

  public function findCompanyUuidByName(string $companyName): ?string
  {
    $filter = "name eq '".$this->odataEscape($companyName)."'";
    $result = $this->request('GET', 'company.json?$filter='.rawurlencode($filter));
    if (! $result['ok'] || ! is_array($result['data'])) {
      return null;
    }

    $uuid = $result['data'][0]['uuid'] ?? null;

    return is_string($uuid) && $uuid !== '' ? $uuid : null;
  }

  public function findCompanyUuidByEmail(string $email): ?string
  {
    $normalized = strtolower(trim($email));
    if ($normalized === '') {
      return null;
    }

    $filter = "email eq '".$this->odataEscape($normalized)."'";
    $result = $this->request('GET', 'company.json?$filter='.rawurlencode($filter));
    if (! $result['ok'] || ! is_array($result['data'])) {
      return null;
    }

    $uuid = $result['data'][0]['uuid'] ?? null;

    return is_string($uuid) && $uuid !== '' ? $uuid : null;
  }

  /**
   * @return list<string>
   */
  public function getCompanyBadgeUuids(string $companyUuid): array
  {
    $filter = "uuid eq '".$this->odataEscape($companyUuid)."'";
    $result = $this->request('GET', 'company.json?$filter='.rawurlencode($filter));
    if (! $result['ok'] || ! is_array($result['data']) || $result['data'] === []) {
      return [];
    }

    $badges = $result['data'][0]['badges'] ?? null;
    if (! is_string($badges) || $badges === '') {
      return [];
    }

    $decoded = json_decode($badges, true);
    if (! is_array($decoded)) {
      return [];
    }

    return array_values(array_filter($decoded, static fn ($uuid) => is_string($uuid) && $uuid !== ''));
  }

  /**
   * @param  array<string, mixed>  $payload
   */
  public function createCompany(array $payload): ?string
  {
    $uuid = isset($payload['uuid']) && is_string($payload['uuid'])
      ? $payload['uuid']
      : (string) Str::uuid();

    $body = array_merge(['uuid' => $uuid], $payload);
    $result = $this->request('POST', 'company.json', $body);
    if (! $result['ok']) {
      return null;
    }

    $headerUuid = $result['headers']['x-record-uuid'][0] ?? null;
    if (is_string($headerUuid) && $headerUuid !== '') {
      return $headerUuid;
    }

    return $uuid;
  }

  /**
   * @param  array<string, mixed>  $payload
   */
  public function updateCompany(string $companyUuid, array $payload): bool
  {
    $body = array_merge(['uuid' => $companyUuid], $payload);
    $result = $this->request('POST', 'company.json', $body);

    return $result['ok'];
  }

  public function findBadgeUuidByName(string $badgeName): ?string
  {
    $filter = "name eq '".$this->odataEscape($badgeName)."'";
    $result = $this->request('GET', 'badge.json?$filter='.rawurlencode($filter));
    if (! $result['ok'] || ! is_array($result['data'])) {
      return null;
    }

    $uuid = $result['data'][0]['uuid'] ?? null;

    return is_string($uuid) && $uuid !== '' ? $uuid : null;
  }

  public function createBadge(string $badgeName): ?string
  {
    $uuid = (string) Str::uuid();
    $result = $this->request('POST', 'badge.json', [
      'uuid' => $uuid,
      'name' => $badgeName,
    ]);
    if (! $result['ok']) {
      return null;
    }

    $headerUuid = $result['headers']['x-record-uuid'][0] ?? null;
    if (is_string($headerUuid) && $headerUuid !== '') {
      return $headerUuid;
    }

    return $uuid;
  }

  /**
   * @param  array<string, mixed>  $payload
   */
  public function createJob(array $payload): ?string
  {
    $uuid = isset($payload['uuid']) && is_string($payload['uuid'])
      ? $payload['uuid']
      : (string) Str::uuid();

    $body = array_merge(['uuid' => $uuid], $payload);
    $result = $this->request('POST', 'job.json', $body);
    if (! $result['ok']) {
      return null;
    }

    $headerUuid = $result['headers']['x-record-uuid'][0] ?? null;
    if (is_string($headerUuid) && $headerUuid !== '') {
      return $headerUuid;
    }

    return $uuid;
  }

  /**
   * @param  array{first?: string, last?: string, email?: string, phone?: string, mobile?: string}  $fields
   */
  public function createJobContact(string $jobUuid, array $fields): bool
  {
    $type = isset($fields['type']) && is_string($fields['type']) && $fields['type'] !== ''
      ? $fields['type']
      : 'JOB';

    $payload = [
      'type' => $type,
      'job_uuid' => $jobUuid,
    ];

    foreach (['first', 'last', 'email', 'phone', 'mobile'] as $key) {
      $value = isset($fields[$key]) ? trim((string) $fields[$key]) : '';
      if ($value !== '') {
        $payload[$key] = $value;
      }
    }

    $hasContactData = false;
    foreach (['first', 'last', 'email', 'phone', 'mobile'] as $key) {
      if (isset($payload[$key])) {
        $hasContactData = true;
        break;
      }
    }

    if (! $hasContactData) {
      return true;
    }

    $result = $this->request('POST', 'jobcontact.json', $payload);

    if (! $result['ok']) {
      Log::warning('zia_operator_servicem8_job_contact_failed', [
        'status' => $result['status'],
        'body' => mb_substr((string) $result['body'], 0, 500),
        'job_uuid' => $jobUuid,
      ]);
    }

    return $result['ok'];
  }

  public function createNote(string $relatedObjectUuid, string $note, string $relatedObject = 'company'): bool
  {
    $result = $this->request('POST', 'note.json', [
      'uuid' => (string) Str::uuid(),
      'related_object' => $relatedObject,
      'related_object_uuid' => $relatedObjectUuid,
      'note' => $note,
    ]);

    if (! $result['ok']) {
      Log::warning('zia_operator_servicem8_note_failed', [
        'status' => $result['status'],
        'body' => mb_substr((string) $result['body'], 0, 500),
        'related_object' => $relatedObject,
        'related_object_uuid' => $relatedObjectUuid,
      ]);
    }

    return $result['ok'];
  }

  /**
   * @param  list<string>  $badgeUuids
   */
  public function applyBadgesToCompany(string $companyUuid, array $badgeUuids): bool
  {
    if ($badgeUuids === []) {
      return true;
    }

    $existing = $this->getCompanyBadgeUuids($companyUuid);
    $merged = array_values(array_unique(array_merge($existing, $badgeUuids)));

    return $this->updateCompany($companyUuid, [
      'badges' => json_encode($merged, JSON_THROW_ON_ERROR),
    ]);
  }

  private function apiBase(): string
  {
    $base = (string) config('zia.servicem8_api_base', 'https://api.servicem8.com/api_1.0/');

    return rtrim($base, '/').'/';
  }

  private function odataEscape(string $value): string
  {
    return str_replace("'", "''", $value);
  }

  /**
   * @return array{ok: bool, status: int, body: string, headers: array<string, mixed>, data: mixed}
   */
  private function failedResult(int $status, string $body): array
  {
    return [
      'ok' => false,
      'status' => $status,
      'body' => $body,
      'headers' => [],
      'data' => null,
    ];
  }
}