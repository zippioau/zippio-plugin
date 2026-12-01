<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class ServiceM8OAuthStateStore
{
  public function put(string $state, string $siteUrl, string $returnUrl, ?int $installId = null): void
  {
    $ttlSeconds = (int) config('servicem8.state_ttl_seconds');

    $payload = [
      'site_url' => $siteUrl,
      'return_url' => $returnUrl,
      'created_at' => now()->toIso8601String(),
    ];

    if ($installId !== null && $installId > 0) {
      $payload['install_id'] = $installId;
    }

    Cache::put(
      $this->cacheKey($state),
      $payload,
      now()->addSeconds(max(1, $ttlSeconds)),
    );
  }

  /**
   * @return array{site_url: string, return_url: string, created_at: string, install_id?: int}|null
   */
  public function get(string $state): ?array
  {
    $payload = Cache::get($this->cacheKey($state));

    if (! is_array($payload)) {
      return null;
    }

    $siteUrl = $payload['site_url'] ?? null;
    $returnUrl = $payload['return_url'] ?? null;
    $createdAt = $payload['created_at'] ?? null;

    if (! is_string($siteUrl) || ! is_string($returnUrl) || ! is_string($createdAt)) {
      return null;
    }

    $normalized = [
      'site_url' => $siteUrl,
      'return_url' => $returnUrl,
      'created_at' => $createdAt,
    ];

    return $this->mergeInstallId($payload, $normalized);
  }

  public function forget(string $state): void
  {
    Cache::forget($this->cacheKey($state));
  }

  /**
   * @return array{site_url: string, return_url: string, created_at: string, install_id?: int}|null
   */
  public function pull(string $state): ?array
  {
    $payload = Cache::pull($this->cacheKey($state));

    if (! is_array($payload)) {
      return null;
    }

    $siteUrl = $payload['site_url'] ?? null;
    $returnUrl = $payload['return_url'] ?? null;
    $createdAt = $payload['created_at'] ?? null;

    if (! is_string($siteUrl) || ! is_string($returnUrl) || ! is_string($createdAt)) {
      return null;
    }

    $normalized = [
      'site_url' => $siteUrl,
      'return_url' => $returnUrl,
      'created_at' => $createdAt,
    ];

    return $this->mergeInstallId($payload, $normalized);
  }

  /**
   * @param  array<string, mixed>  $payload
   * @param  array{site_url: string, return_url: string, created_at: string}  $normalized
   * @return array{site_url: string, return_url: string, created_at: string, install_id?: int}
   */
  private function mergeInstallId(array $payload, array $normalized): array
  {
    $installId = filter_var($payload['install_id'] ?? null, FILTER_VALIDATE_INT);
    if ($installId !== false && $installId > 0) {
      $normalized['install_id'] = (int) $installId;
    }

    return $normalized;
  }

  private function cacheKey(string $state): string
  {
    return 'servicem8_oauth_state:'.hash('sha256', $state);
  }
}
