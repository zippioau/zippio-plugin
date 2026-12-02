<?php

namespace App\Services;

use App\Http\Resources\ServiceM8OAuthTokenResource;
use App\Models\ServiceM8Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\Cookie;

class ServiceM8OAuthExternalService
{
  private const OAUTH_STATE_COOKIE = 'servicem8_oauth_state';

  private const CALLBACK_ENDPOINT = 'servicem8/oauth/callback';

  public function __construct(
    private readonly ServiceM8OAuthGuard $oauthGuard,
    private readonly ServiceM8OAuthConnectSignatureValidator $connectSignatureValidator,
    private readonly ServiceM8OAuthStateStore $stateStore,
    private readonly ServiceM8OAuthHandoffStore $handoffStore,
    private readonly ServiceM8TokenExchangeService $tokenExchangeService,
    private readonly ProxyErrorAlertService $proxyErrorAlertService,
  ) {}

  /**
   * @param  array{
   *   return_url: string,
   *   site_url: string,
   *   ts: int,
   *   sig: string,
   *   install_id?: int,
   *   install_uid?: string,
   * }  $query
   */
  public function connect(array $query): JsonResponse|RedirectResponse
  {
    if (! $this->oauthGuard->isEnabled()) {
      return response()->json(['message' => 'ServiceM8 OAuth is disabled'], 403);
    }

    $returnUrl = $query['return_url'];
    $siteUrl = $query['site_url'];

    $validation = $this->connectSignatureValidator->validateConnect($query);
    if (! $validation->valid) {
      return response()->json([
        'code' => 'invalid_connect_signature',
        'message' => 'Invalid or expired connect signature.',
      ], 403);
    }

    if (! $this->returnUrlHostMatchesSiteUrl($returnUrl, $siteUrl)) {
      return response()->json([
        'code' => 'return_url_host_mismatch',
        'message' => 'The return URL host must match the site URL host.',
      ], 422);
    }

    $settings = ServiceM8Setting::current();
    $appId = $settings->app_id;

    if (! is_string($appId) || $appId === '') {
      return response()->json(['message' => 'ServiceM8 OAuth is not configured'], 503);
    }

    $state = Str::random(64);
    $this->stateStore->put($state, $siteUrl, $returnUrl, $validation->installId);

    $authorizeUrl = (string) config('servicem8.oauth_authorize_url');
    $scopes = config('servicem8.oauth_scopes');
    $scopeString = is_array($scopes) ? implode(' ', $scopes) : '';

    $redirectTarget = $authorizeUrl.'?'.http_build_query([
      'response_type' => 'code',
      'client_id' => $appId,
      'redirect_uri' => $settings->publicRedirectUri(),
      'scope' => $scopeString,
      'state' => $state,
    ]);

    return redirect()
      ->away($redirectTarget)
      ->withCookie($this->stateCookie($state));
  }

  public function callback(Request $request): JsonResponse|RedirectResponse
  {
    if (! $this->oauthGuard->isEnabled()) {
      return response()->json(['message' => 'ServiceM8 OAuth is disabled'], 403);
    }

    $state = $this->resolveCallbackState($request);
    $oauthError = $request->query('error');
    if (is_string($oauthError) && $oauthError !== '') {
      return $this->handleOAuthProviderError($state, $oauthError, $request->query('error_description'));
    }

    $code = $request->query('code');
    if (! is_string($code) || $code === '') {
      return response()->json([
        'code' => 'missing_authorization_code',
        'message' => 'Missing authorization code.',
      ], 400);
    }

    if (! is_string($state) || $state === '') {
      return response()->json([
        'code' => 'missing_oauth_state',
        'message' => 'Missing OAuth state.',
      ], 400);
    }

    $stored = $this->stateStore->pull($state);

    if ($stored === null) {
      return response()->json(['message' => 'Invalid or expired OAuth state.'], 400);
    }

    $returnUrl = $stored['return_url'];
    $tokenPayload = $this->tokenExchangeService->exchangeAuthorizationCode($code);

    if ($tokenPayload === null) {
      $this->proxyErrorAlertService->maybeNotify(
        self::CALLBACK_ENDPOINT,
        'oauth_failure',
        'ServiceM8 authorization code exchange failed.',
      );

      return redirect()
        ->away($this->appendQueryParams($returnUrl, [
          'servicem8_oauth' => 'error',
        ]))
        ->withoutCookie(self::OAUTH_STATE_COOKIE);
    }

    $handoffCode = $this->handoffStore->issue($tokenPayload);

    return redirect()
      ->away($this->appendQueryParams($returnUrl, [
        'servicem8_oauth' => 'connected',
        'handoff' => $handoffCode,
      ]))
      ->withoutCookie(self::OAUTH_STATE_COOKIE);
  }

  public function exchange(string $handoff): JsonResponse
  {
    if (! $this->oauthGuard->isEnabled()) {
      return response()->json(['message' => 'ServiceM8 OAuth is disabled'], 403);
    }

    $tokenPayload = $this->handoffStore->consume($handoff);

    if ($tokenPayload === null) {
      return response()->json([
        'code' => 'invalid_handoff',
        'message' => 'The handoff code is invalid or expired.',
      ], 400);
    }

    return response()->json([
      'data' => new ServiceM8OAuthTokenResource($tokenPayload),
    ]);
  }

  public function refresh(string $refreshToken): JsonResponse
  {
    try {
      $result = $this->tokenExchangeService->refreshForExternalApi($refreshToken);
    } catch (RuntimeException) {
      return response()->json(['message' => 'ServiceM8 OAuth is disabled'], 403);
    }

    if ($result['ok']) {
      return response()->json([
        'data' => new ServiceM8OAuthTokenResource($result['data']),
      ]);
    }

    return response()->json([
      'code' => $result['code'],
      'message' => $result['message'],
    ], $result['status']);
  }

  private function resolveCallbackState(Request $request): ?string
  {
    $state = $request->query('state');
    if (is_string($state) && $state !== '') {
      return $state;
    }

    $cookieState = $request->cookie(self::OAUTH_STATE_COOKIE);

    return is_string($cookieState) && $cookieState !== '' ? $cookieState : null;
  }

  private function handleOAuthProviderError(
    ?string $state,
    string $oauthError,
    mixed $errorDescription,
  ): JsonResponse|RedirectResponse {
    $this->proxyErrorAlertService->maybeNotify(
      self::CALLBACK_ENDPOINT,
      'oauth_failure',
      'ServiceM8 authorization was rejected.',
    );

    if (is_string($state) && $state !== '') {
      $stored = $this->stateStore->pull($state);
      if ($stored !== null) {
        return redirect()
          ->away($this->appendQueryParams($stored['return_url'], [
            'servicem8_oauth' => 'error',
            'servicem8_oauth_error' => $oauthError,
          ]))
          ->withoutCookie(self::OAUTH_STATE_COOKIE);
      }
    }

    $description = is_string($errorDescription) ? $errorDescription : '';

    return response()->json([
      'code' => 'oauth_provider_error',
      'message' => 'ServiceM8 authorization failed.',
      'error' => $oauthError,
      'error_description' => $description,
    ], 400);
  }

  private function stateCookie(string $state): Cookie
  {
    $ttlSeconds = max(1, (int) config('servicem8.state_ttl_seconds'));

    return cookie(
      self::OAUTH_STATE_COOKIE,
      $state,
      (int) ceil($ttlSeconds / 60),
      '/',
      null,
      true,
      true,
      false,
      'lax',
    );
  }

  private function returnUrlHostMatchesSiteUrl(string $returnUrl, string $siteUrl): bool
  {
    $returnHost = parse_url($returnUrl, PHP_URL_HOST);
    $siteHost = parse_url($siteUrl, PHP_URL_HOST);

    if (! is_string($returnHost) || $returnHost === '' || ! is_string($siteHost) || $siteHost === '') {
      return false;
    }

    return strcasecmp($returnHost, $siteHost) === 0;
  }

  /**
   * @param  array<string, string>  $params
   */
  private function appendQueryParams(string $url, array $params): string
  {
    $separator = str_contains($url, '?') ? '&' : '?';

    return $url.$separator.http_build_query($params);
  }
}
