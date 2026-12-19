<?php

namespace App\Services;

use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class ZiaWebsiteVisitorTokenService
{
  public function issueVisitorId(?string $requestedVisitorId): string
  {
    if (is_string($requestedVisitorId) && $requestedVisitorId !== '' && Str::isUuid($requestedVisitorId)) {
      return $requestedVisitorId;
    }

    return (string) Str::uuid();
  }

  public function issueToken(string $visitorId): string
  {
    return $this->sign($visitorId);
  }

  public function assertValid(string $visitorId, string $token): void
  {
    if ($visitorId === '' || ! Str::isUuid($visitorId)) {
      throw new AccessDeniedHttpException('Invalid visitor token.');
    }

    if ($token === '' || ! hash_equals($this->sign($visitorId), $token)) {
      throw new AccessDeniedHttpException('Invalid visitor token.');
    }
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