<?php

namespace App\Support;

use Illuminate\Http\Client\Response;

final class ZiaLlmHttpDiagnostics
{
  public static function failureMessage(Response $response): string
  {
    $status = $response->status();
    $apiMessage = self::extractErrorMessage($response);
    if ($apiMessage !== null) {
      return "LLM API returned HTTP {$status}: {$apiMessage}";
    }

    $body = trim($response->body());
    if ($body !== '' && strlen($body) <= 500) {
      return "LLM API returned HTTP {$status}: {$body}";
    }

    return "LLM API returned HTTP {$status}.";
  }

  private static function extractErrorMessage(Response $response): ?string
  {
    $error = $response->json('error');
    if (is_string($error) && $error !== '') {
      return $error;
    }

    if (is_array($error) && is_string($error['message'] ?? null) && $error['message'] !== '') {
      return $error['message'];
    }

    $message = $response->json('message');
    if (is_string($message) && $message !== '') {
      return $message;
    }

    return null;
  }
}