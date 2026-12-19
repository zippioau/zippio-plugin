<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Freemius REST client for server-side install and license lookups (product Bearer token).
 */
class FreemiusApiClient
{
  private const API_VERSION = '1';

  private const FORMAT = 'json';

  public function __construct(
    private readonly ?PendingRequest $http = null,
  ) {}

  /**
   * @return array<string, mixed>|null
   */
  public function getInstall(int $productId, int $installId): ?array
  {
    $path = "/products/{$productId}/installs/{$installId}";

    return $this->normalizeEntityPayload($this->get($path), 'install');
  }

  /**
   * @param  array<string, mixed>|null  $install  Prior install payload (may include license_id)
   * @return array<string, mixed>|null
   */
  /**
   * @return list<array<string, mixed>>|null
   */
  public function getProductPlans(int $productId): ?array
  {
    $payload = $this->get("/products/{$productId}/plans");

    if ($payload === null) {
      return null;
    }

    $plans = $payload['plans'] ?? null;

    return is_array($plans) ? $plans : null;
  }

  public function getInstallLicense(
    int $productId,
    int $installId,
    string $installUid,
    ?array $install = null,
  ): ?array {
    $licenseId = filter_var($install['license_id'] ?? null, FILTER_VALIDATE_INT);
    if ($licenseId !== false && $licenseId > 0) {
      $fromList = $this->licenseFromInstallList($productId, $installId, $licenseId);
      if ($fromList !== null) {
        return $fromList;
      }

      $byId = $this->normalizeEntityPayload(
        $this->get("/products/{$productId}/installs/{$installId}/licenses/{$licenseId}"),
        'license',
      );
      if ($byId !== null) {
        return $byId;
      }
    }

    $path = "/products/{$productId}/installs/{$installId}/license?uid=".rawurlencode($installUid);

    return $this->normalizeEntityPayload($this->get($path), 'license');
  }

  /**
   * Product Bearer auth can list licenses for an install without license_key query params.
   *
   * @return array<string, mixed>|null
   */
  private function licenseFromInstallList(int $productId, int $installId, int $licenseId): ?array
  {
    $payload = $this->get("/products/{$productId}/installs/{$installId}/licenses");
    if ($payload === null) {
      return null;
    }

    $licenses = $payload['licenses'] ?? null;
    if (! is_array($licenses)) {
      return null;
    }

    $licenseIdString = (string) $licenseId;
    foreach ($licenses as $license) {
      if (! is_array($license)) {
        continue;
      }

      $candidateId = $license['id'] ?? null;
      if ($candidateId === null) {
        continue;
      }

      if ((string) $candidateId === $licenseIdString) {
        return $license;
      }
    }

    return null;
  }

  /**
   * @return array<string, mixed>|null
   */
  private function get(string $relativePath): ?array
  {
    $token = $this->bearerToken();
    if ($token === '') {
      if (config('app.debug')) {
        Log::warning('freemius_api.missing_bearer_token');
      }

      return null;
    }

    $resourcePath = $this->productScopedResourcePath($relativePath);
    $url = rtrim((string) config('freemius.api.base_url'), '/').$resourcePath;

    $response = $this->requestClient()
      ->withToken($token)
      ->get($url);

    if (! $response->successful()) {
      $this->logFailedResponse($url, $response->status(), $response->body());

      return null;
    }

    $decoded = $response->json();

    return is_array($decoded) ? $decoded : null;
  }

  /**
   * @param  array<string, mixed>|null  $payload
   * @return array<string, mixed>|null
   */
  private function normalizeEntityPayload(?array $payload, string $nestedKey): ?array
  {
    if ($payload === null) {
      return null;
    }

    $nested = $payload[$nestedKey] ?? null;
    if (is_array($nested)) {
      return $nested;
    }

    return $payload;
  }

  private function logFailedResponse(string $url, int $status, string $body): void
  {
    if (! config('app.debug')) {
      return;
    }

    Log::warning('freemius_api.request_failed', [
      'url' => $url,
      'status' => $status,
      'body' => mb_substr($body, 0, 500),
    ]);
  }

  private function bearerToken(): string
  {
    $token = config('freemius.api.bearer_token');
    if (is_string($token) && $token !== '') {
      return $token;
    }

    return '';
  }

  /**
   * Product scope: /v1/products/{product_id}/installs/{install_id}.json
   */
  private function productScopedResourcePath(string $relativePath): string
  {
    $path = trim($relativePath, '/');
    $query = '';
    $queryPos = strpos($path, '?');

    if ($queryPos !== false) {
      $query = substr($path, $queryPos);
      $path = substr($path, 0, $queryPos);
    }

    $formatSuffix = '.'.self::FORMAT;
    if (str_ends_with(strtolower($path), $formatSuffix)) {
      $path = substr($path, 0, -strlen($formatSuffix));
    }

    $hasExtension = str_contains($path, '.');

    return '/v'.self::API_VERSION.'/'. $path
      .(! $hasExtension ? '.'.self::FORMAT : '')
      .$query;
  }

  private function requestClient(): PendingRequest
  {
    return $this->http ?? Http::timeout(15)->acceptJson();
  }
}
