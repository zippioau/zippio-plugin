<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

class ServiceM8OAuthHandoffStore
{
  /**
   * @param  array<string, mixed>  $tokenPayload
   */
  public function issue(array $tokenPayload): string
  {
    $code = Str::random(64);
    $ttlSeconds = (int) config('servicem8.handoff_code_ttl_seconds');

    Cache::put(
      $this->cacheKey($code),
      Crypt::encryptString((string) json_encode($tokenPayload, JSON_THROW_ON_ERROR)),
      now()->addSeconds(max(1, $ttlSeconds)),
    );

    return $code;
  }

  /**
   * @return array<string, mixed>|null
   */
  public function consume(string $code): ?array
  {
    if ($code === '') {
      return null;
    }

    $encrypted = Cache::pull($this->cacheKey($code));

    if (! is_string($encrypted) || $encrypted === '') {
      return null;
    }

    try {
      $decoded = json_decode(Crypt::decryptString($encrypted), true, 512, JSON_THROW_ON_ERROR);
    } catch (\Throwable) {
      return null;
    }

    return is_array($decoded) ? $decoded : null;
  }

  private function cacheKey(string $code): string
  {
    return 'servicem8_oauth_handoff:'.hash('sha256', $code);
  }
}
