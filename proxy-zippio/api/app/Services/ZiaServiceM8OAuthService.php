<?php

namespace App\Services;

use App\Models\ServiceM8Setting;
use App\Models\ZiaServiceM8Connection;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class ZiaServiceM8OAuthService
{
  public function __construct(
    private readonly ServiceM8OAuthGuard $oauthGuard,
    private readonly ZiaServiceM8OAuthStateStore $stateStore,
    private readonly ServiceM8TokenExchangeService $tokenExchangeService,
  ) {}

  /**
   * @return array{authorize_url: string, state: string}
   */
  public function beginConnect(User $user, string $returnUrl): array
  {
    $this->oauthGuard->assertEnabled();

    $settings = ServiceM8Setting::current();
    if (! is_string($settings->app_id) || $settings->app_id === '') {
      throw new \RuntimeException('ServiceM8 OAuth is not configured.');
    }

    $state = Str::random(64);
    $this->stateStore->put($state, $user->id, $returnUrl);

    $scopes = config('servicem8.operator_oauth_scopes');
    $scopeString = is_array($scopes) ? implode(' ', $scopes) : '';

    $authorizeUrl = (string) config('servicem8.oauth_authorize_url');
    $redirectTarget = $authorizeUrl.'?'.http_build_query([
      'response_type' => 'code',
      'client_id' => $settings->app_id,
      'redirect_uri' => $this->redirectUri(),
      'scope' => $scopeString,
      'state' => $state,
    ]);

    return [
      'authorize_url' => $redirectTarget,
      'state' => $state,
    ];
  }

  public function handleProviderError(mixed $state, string $oauthError, mixed $errorDescription): RedirectResponse
  {
    $this->oauthGuard->assertEnabled();

    if (is_string($state) && $state !== '') {
      $stored = $this->stateStore->pull($state);
      if ($stored !== null) {
        $params = [
          'zia_servicem8_oauth' => 'error',
          'zia_servicem8_oauth_error' => $oauthError,
        ];
        $description = is_string($errorDescription) ? trim($errorDescription) : '';
        if ($description !== '') {
          $params['zia_servicem8_oauth_error_description'] = $description;
        }

        return redirect()->away($this->appendQueryParams($stored['return_url'], $params));
      }
    }

    abort(400, is_string($errorDescription) && $errorDescription !== ''
      ? $errorDescription
      : 'ServiceM8 authorization was rejected.');
  }

  public function handleCallback(string $code, string $state): RedirectResponse
  {
    $this->oauthGuard->assertEnabled();

    $stored = $this->stateStore->pull($state);
    if ($stored === null) {
      abort(400, 'Invalid or expired OAuth state.');
    }

    $tokenPayload = $this->tokenExchangeService->exchangeAuthorizationCode($code, $this->redirectUri());
    if ($tokenPayload === null) {
      abort(502, 'Unable to exchange ServiceM8 authorization code.');
    }

    $this->persistTokenPayload($tokenPayload);

    return redirect()->away($stored['return_url']);
  }

  public function disconnect(): void
  {
    $connection = ZiaServiceM8Connection::current();
    $connection->fill([
      'access_token' => null,
      'refresh_token' => null,
      'expires_at' => null,
    ]);
    $connection->save();
  }

  /**
   * Refresh the stored access token when it is expired or near expiry (e.g. before admin status is shown).
   */
  public function refreshConnectionIfNeeded(): void
  {
    $connection = ZiaServiceM8Connection::current();
    if (! $connection->isConnected() || ! $connection->tokenExpiresSoon()) {
      return;
    }

    if (! $this->refreshConnection($connection)) {
      $this->disconnect();
    }
  }

  public function accessToken(): ?string
  {
    $connection = ZiaServiceM8Connection::current();
    if (! $connection->isConnected()) {
      return null;
    }

    if ($connection->tokenExpiresSoon()) {
      if (! $this->refreshConnection($connection)) {
        $this->disconnect();

        return null;
      }
      $connection = $connection->fresh();
    }

    return is_string($connection?->access_token) && $connection->access_token !== ''
      ? $connection->access_token
      : null;
  }

  public function redirectUri(): string
  {
    $appUrl = rtrim((string) config('app.url'), '/');
    $routePrefix = trim((string) config('external.route_prefix'), '/');
    $callbackPath = trim((string) config('servicem8.operator_oauth_callback_path'), '/');

    return $appUrl.'/'.$routePrefix.'/'.$callbackPath;
  }

  /**
   * @param  array<string, mixed>  $tokenPayload
   */
  private function persistTokenPayload(array $tokenPayload): void
  {
    $connection = ZiaServiceM8Connection::current();

    $expiresIn = filter_var($tokenPayload['expires_in'] ?? null, FILTER_VALIDATE_INT);
    $expiresAt = $expiresIn !== false && $expiresIn > 0
      ? Carbon::now()->addSeconds($expiresIn)
      : null;

    $connection->fill([
      'access_token' => $tokenPayload['access_token'] ?? null,
      'refresh_token' => $tokenPayload['refresh_token'] ?? null,
      'expires_at' => $expiresAt,
    ]);
    $connection->save();
  }

  /**
   * @param  array<string, string>  $params
   */
  private function appendQueryParams(string $url, array $params): string
  {
    $separator = str_contains($url, '?') ? '&' : '?';

    return $url.$separator.http_build_query($params);
  }

  private function refreshConnection(ZiaServiceM8Connection $connection): bool
  {
    $refreshToken = $connection->refresh_token;
    if (! is_string($refreshToken) || $refreshToken === '') {
      return false;
    }

    $payload = $this->tokenExchangeService->exchangeRefreshToken($refreshToken);
    if ($payload === null) {
      return false;
    }

    $this->persistTokenPayload($payload);

    return true;
  }
}