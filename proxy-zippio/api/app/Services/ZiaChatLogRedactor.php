<?php

namespace App\Services;

class ZiaChatLogRedactor
{
  /**
   * @param  mixed  $value
   * @return mixed
   */
  public function redact(mixed $value): mixed
  {
    if (is_string($value)) {
      return $this->redactString($value);
    }

    if (is_array($value)) {
      $redacted = [];
      foreach ($value as $key => $item) {
        if (is_string($key) && $this->isSensitiveKey($key)) {
          $redacted[$key] = '[REDACTED]';

          continue;
        }

        $redacted[$key] = $this->redact($item);
      }

      return $redacted;
    }

    return $value;
  }

  public function redactString(string $text): string
  {
    $patterns = [
      '/\b(?:password|passwd|pwd)\s*[=:]\s*\S+/iu' => 'password=[REDACTED]',
      '/\b(?:licen[cs]e|licence)\s*(?:key)?\s*[=:]\s*\S+/iu' => 'license=[REDACTED]',
      '/\bsk-(?:ant|install)[-_a-zA-Z0-9]{8,}\b/u' => '[REDACTED]',
      '/\b(?:secret|api[_-]?key)\s*[=:]\s*\S+/iu' => 'secret=[REDACTED]',
    ];

    foreach ($patterns as $pattern => $replacement) {
      $text = (string) preg_replace($pattern, $replacement, $text);
    }

    return $text;
  }

  private function isSensitiveKey(string $key): bool
  {
    $normalized = strtolower($key);

    return str_contains($normalized, 'password')
      || str_contains($normalized, 'secret')
      || str_contains($normalized, 'licen')
      || str_contains($normalized, 'api_key');
  }
}