<?php

namespace App\Support;

class ServiceM8SensitiveDataRedactor
{
  private const REDACTED = '[REDACTED]';

  /**
   * @var list<string>
   */
  private const SENSITIVE_KEYS = [
    'access_token',
    'refresh_token',
    'client_secret',
    'code',
    'handoff_code',
    'assertion',
    'password',
  ];

  public function redact(mixed $value): mixed
  {
    if (is_array($value)) {
      $redacted = [];

      foreach ($value as $key => $item) {
        if (is_string($key) && $this->isSensitiveKey($key)) {
          $redacted[$key] = self::REDACTED;

          continue;
        }

        $redacted[$key] = $this->redact($item);
      }

      return $redacted;
    }

    if (is_string($value) && $this->looksLikeBearerToken($value)) {
      return self::REDACTED;
    }

    return $value;
  }

  private function isSensitiveKey(string $key): bool
  {
    $normalized = strtolower($key);

    if (in_array($normalized, self::SENSITIVE_KEYS, true)) {
      return true;
    }

    return str_contains($normalized, 'token') || str_contains($normalized, 'secret');
  }

  private function looksLikeBearerToken(string $value): bool
  {
    return str_starts_with($value, 'Bearer ');
  }
}
