<?php

namespace App\Services;

use Illuminate\Http\Client\Response;

class ServiceM8OAuthTokenErrorMapper
{
  /**
   * @return array{code: string, status: int, message: string}
   */
  public function mapFailedResponse(Response $response): array
  {
    $status = $response->status();
    $body = $response->json();
    $oauthError = is_array($body) && is_string($body['error'] ?? null) ? $body['error'] : null;

    if ($status === 401 || ($status === 400 && $oauthError === 'invalid_grant')) {
      return [
        'code' => 'invalid_refresh_token',
        'status' => 401,
        'message' => 'The refresh token is invalid or expired.',
      ];
    }

    if ($status >= 500) {
      return [
        'code' => 'servicem8_unavailable',
        'status' => 502,
        'message' => 'ServiceM8 is temporarily unavailable.',
      ];
    }

    return [
      'code' => 'servicem8_token_error',
      'status' => 502,
      'message' => 'ServiceM8 token request failed.',
    ];
  }
}
