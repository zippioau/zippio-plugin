<?php

namespace App\Support;

class ProxyErrorAlertRedactor
{
  public static function redact(string $message): string
  {
    $redacted = preg_replace('/Bearer\s+\S+/i', 'Bearer [REDACTED]', $message) ?? $message;
    $redacted = preg_replace('/AIza[0-9A-Za-z\-_]+/', '[REDACTED]', $redacted) ?? $redacted;
    $redacted = preg_replace('/client_secret=[^\s&]+/i', 'client_secret=[REDACTED]', $redacted) ?? $redacted;
    $redacted = preg_replace('/\bcode=[^\s&]+/i', 'code=[REDACTED]', $redacted) ?? $redacted;
    $redacted = preg_replace('/refresh_token=[^\s&]+/i', 'refresh_token=[REDACTED]', $redacted) ?? $redacted;

    return $redacted;
  }
}
