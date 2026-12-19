<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class ZiaServiceM8OAuthStateStore
{
  public function put(string $state, int $userId, string $returnUrl): void
  {
    $ttlSeconds = (int) config('servicem8.state_ttl_seconds');

    Cache::put(
      $this->cacheKey($state),
      [
        'user_id' => $userId,
        'return_url' => $returnUrl,
        'created_at' => now()->toIso8601String(),
      ],
      now()->addSeconds(max(1, $ttlSeconds)),
    );
  }

  /**
   * @return array{user_id: int, return_url: string, created_at: string}|null
   */
  public function pull(string $state): ?array
  {
    $payload = Cache::pull($this->cacheKey($state));

    if (! is_array($payload)) {
      return null;
    }

    $userId = filter_var($payload['user_id'] ?? null, FILTER_VALIDATE_INT);
    $returnUrl = $payload['return_url'] ?? null;
    $createdAt = $payload['created_at'] ?? null;

    if ($userId === false || $userId <= 0 || ! is_string($returnUrl) || ! is_string($createdAt)) {
      return null;
    }

    return [
      'user_id' => $userId,
      'return_url' => $returnUrl,
      'created_at' => $createdAt,
    ];
  }

  private function cacheKey(string $state): string
  {
    return 'zia_servicem8_oauth_state:'.hash('sha256', $state);
  }
}