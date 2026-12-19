<?php

namespace App\Services;

use App\Models\ServiceM8Setting;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ServiceM8TokenExchangeService
{
  public function __construct(
    private readonly ServiceM8OAuthGuard $oauthGuard,
    private readonly ServiceM8OAuthTokenErrorMapper $tokenErrorMapper,
  ) {}

  /**
   * @return array<string, mixed>|null
   */
  public function exchangeAuthorizationCode(string $code, ?string $redirectUri = null): ?array
  {
    $this->oauthGuard->assertEnabled();

    $settings = ServiceM8Setting::current();

    return $this->extractTokenPayload($this->postTokenRequest([
      'grant_type' => 'authorization_code',
      'client_id' => (string) $settings->app_id,
      'client_secret' => (string) $settings->client_secret,
      'code' => $code,
      'redirect_uri' => $redirectUri ?? $settings->publicRedirectUri(),
    ]));
  }

  /**
   * @return array<string, mixed>|null
   */
  public function exchangeRefreshToken(string $refreshToken): ?array
  {
    $this->oauthGuard->assertEnabled();

    $settings = ServiceM8Setting::current();

    return $this->extractTokenPayload($this->postTokenRequest([
      'grant_type' => 'refresh_token',
      'client_id' => (string) $settings->app_id,
      'client_secret' => (string) $settings->client_secret,
      'refresh_token' => $refreshToken,
    ]));
  }

  /**
   * @return array{ok: true, data: array<string, mixed>}|array{ok: false, code: string, status: int, message: string}
   */
  public function refreshForExternalApi(string $refreshToken): array
  {
    $this->oauthGuard->assertEnabled();

    $settings = ServiceM8Setting::current();
    $response = $this->postTokenRequest([
      'grant_type' => 'refresh_token',
      'client_id' => (string) $settings->app_id,
      'client_secret' => (string) $settings->client_secret,
      'refresh_token' => $refreshToken,
    ]);

    $payload = $this->extractTokenPayload($response);

    if ($payload !== null) {
      return [
        'ok' => true,
        'data' => $payload,
      ];
    }

    $mapped = $this->tokenErrorMapper->mapFailedResponse($response);

    return [
      'ok' => false,
      'code' => $mapped['code'],
      'status' => $mapped['status'],
      'message' => $mapped['message'],
    ];
  }

  /**
   * @param  array<string, string>  $form
   */
  private function postTokenRequest(array $form): Response
  {
    return Http::asForm()
      ->acceptJson()
      ->timeout(15)
      ->post((string) config('servicem8.oauth_token_url'), $form);
  }

  /**
   * @return array<string, mixed>|null
   */
  private function extractTokenPayload(Response $response): ?array
  {
    if ($response->failed()) {
      Log::error('ServiceM8 token exchange failed', $this->oauthGuard->redactLogContext([
        'status' => $response->status(),
        'body' => $response->json(),
      ]));

      return null;
    }

    $payload = $response->json();

    if (! is_array($payload)) {
      return null;
    }

    $accessToken = $payload['access_token'] ?? null;

    if (! is_string($accessToken) || $accessToken === '') {
      Log::error('ServiceM8 token exchange returned an invalid payload', $this->oauthGuard->redactLogContext([
        'body' => $payload,
      ]));

      return null;
    }

    return $payload;
  }
}
