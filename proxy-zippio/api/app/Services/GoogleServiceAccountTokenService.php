<?php

namespace App\Services;

use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Http;

class GoogleServiceAccountTokenService
{
  public function accessTokenFromCredentials(array $credentials, array $scopes): ?string
  {
    $clientEmail = $credentials['client_email'] ?? null;
    $privateKey = $credentials['private_key'] ?? null;

    if (! is_string($clientEmail) || $clientEmail === '' || ! is_string($privateKey) || $privateKey === '') {
      return null;
    }

    $now = time();
    $jwt = JWT::encode([
      'iss' => $clientEmail,
      'sub' => $clientEmail,
      'aud' => (string) config('google_billing.oauth_token_url'),
      'iat' => $now,
      'exp' => $now + 3600,
      'scope' => implode(' ', $scopes),
    ], $privateKey, 'RS256');

    $response = Http::asForm()
      ->timeout(15)
      ->post((string) config('google_billing.oauth_token_url'), [
        'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
        'assertion' => $jwt,
      ]);

    if ($response->failed()) {
      return null;
    }

    $token = $response->json('access_token');

    return is_string($token) && $token !== '' ? $token : null;
  }
}
