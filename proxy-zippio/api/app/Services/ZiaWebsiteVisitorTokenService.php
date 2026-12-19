<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class ZiaWebsiteVisitorTokenService
{
  public function resolveVisitorIdForConfig(
    ?string $requestedVisitorId,
    ?string $requestedToken,
    string $clientIp,
  ): string {
    if (
      is_string($requestedVisitorId)
      && $requestedVisitorId !== ''
      && Str::isUuid($requestedVisitorId)
      && is_string($requestedToken)
      && $requestedToken !== ''
      && $this->isValidToken($requestedVisitorId, $requestedToken)
    ) {
      return $requestedVisitorId;
    }

    $cacheKey = $this->ipVisitorCacheKey($clientIp);
    $bound = Cache::get($cacheKey);
    if (is_string($bound) && Str::isUuid($bound)) {
      return $bound;
    }

    $visitorId = (string) Str::uuid();
    Cache::put($cacheKey, $visitorId, now()->endOfDay());

    return $visitorId;
  }

  public function issueToken(string $visitorId): string
  {
    return $this->sign($visitorId);
  }

  public function assertValid(string $visitorId, string $token): void
  {
    if (! $this->isValidToken($visitorId, $token)) {
      throw new AccessDeniedHttpException('Invalid visitor token.');
    }
  }

  public function isValidToken(string $visitorId, string $token): bool
  {
    if ($visitorId === '' || ! Str::isUuid($visitorId) || $token === '') {
      return false;
    }

    return hash_equals($this->sign($visitorId), $token);
  }

  private function ipVisitorCacheKey(string $clientIp): string
  {
    return 'zia_website_visitor_ip:'.hash('sha256', $clientIp).':'.now()->toDateString();
  }

  private function sign(string $visitorId): string
  {
    $payload = $visitorId.'|'.now()->toDateString();

    return hash_hmac('sha256', $payload, $this->secret());
  }

  private function secret(): string
  {
    $configured = config('zia.website_visitor_token_secret');

    return is_string($configured) && $configured !== ''
      ? $configured
      : (string) config('app.key');
  }
}