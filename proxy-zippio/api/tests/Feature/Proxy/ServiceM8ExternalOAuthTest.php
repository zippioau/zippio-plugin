<?php

use App\Models\ProxyAlertSetting;
use App\Notifications\ProxyErrorAlertNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

describe('ServiceM8 external OAuth', function () {
  beforeEach(function () {
    Config::set('app.url', 'https://crm.example.com');
    Config::set('cache.default', 'array');
    Cache::flush();
    configureZippioInstallAuthForFeatureTests();
    configureServiceM8Settings([
      'oauth_enabled' => true,
    ]);
  });

  describe('connect', function () {
    it('redirects connect with install-scoped query signature', function () {
      Http::fake([
        'api.freemius.com/*' => Http::sequence()
          ->push([
            'id' => '12345',
            'url' => 'https://crm.example.com',
            'secret_key' => 'sk_install_secret_for_tests',
          ])
          ->push([
            'is_cancelled' => false,
            'expiration' => null,
          ]),
      ]);

      $returnUrl = 'https://crm.example.com/wp-admin/admin.php?page=oauth-done';
      $siteUrl = 'https://crm.example.com';
      $query = servicem8InstallConnectQuery($returnUrl, $siteUrl);

      $response = $this->get(servicem8OAuthPath('connect').'?'.http_build_query($query));

      $response->assertRedirect();
      expect($response->headers->get('Location'))->toStartWith((string) config('servicem8.oauth_authorize_url'));
    });

    it('rejects connect with invalid install-scoped signature', function () {
      Http::fake([
        'api.freemius.com/*' => Http::sequence()
          ->push([
            'id' => '12345',
            'url' => 'https://crm.example.com',
            'secret_key' => 'sk_install_secret_for_tests',
          ])
          ->push([
            'is_cancelled' => false,
            'expiration' => null,
          ]),
      ]);

      $returnUrl = 'https://crm.example.com/done';
      $siteUrl = 'https://crm.example.com';
      $query = servicem8InstallConnectQuery($returnUrl, $siteUrl);
      $query['sig'] = str_repeat('a', 64);

      $response = $this->get(servicem8OAuthPath('connect').'?'.http_build_query($query));

      $response->assertForbidden()
        ->assertJsonPath('code', 'invalid_connect_signature');
    });

    it('rejects connect when install_id is missing', function () {
      $returnUrl = 'https://crm.example.com/done';
      $siteUrl = 'https://crm.example.com';
      $timestamp = time();

      $response = $this->get(
        servicem8OAuthPath('connect').'?'.http_build_query([
          'return_url' => $returnUrl,
          'site_url' => $siteUrl,
          'ts' => $timestamp,
          'sig' => str_repeat('a', 64),
          'install_uid' => '0123456789abcdef0123456789abcdef',
        ]),
        ['Accept' => 'application/json'],
      );

      $response->assertUnprocessable()
        ->assertJsonValidationErrors(['install_id']);
    });

    it('rejects connect when oauth is disabled', function () {
      configureServiceM8Settings(['oauth_enabled' => false]);

      Http::fake([
        'api.freemius.com/*' => Http::sequence()
          ->push([
            'id' => '12345',
            'url' => 'https://crm.example.com',
            'secret_key' => 'sk_install_secret_for_tests',
          ])
          ->push([
            'is_cancelled' => false,
            'expiration' => null,
          ]),
      ]);

      $returnUrl = 'https://crm.example.com/done';
      $siteUrl = 'https://crm.example.com';
      $query = servicem8InstallConnectQuery($returnUrl, $siteUrl);

      $response = $this->get(servicem8OAuthPath('connect').'?'.http_build_query($query));

      $response->assertForbidden()
        ->assertJson(['message' => 'ServiceM8 OAuth is disabled']);
    });
  });

  describe('exchange and refresh', function () {
    beforeEach(function () {
      fakeFreemiusApiForInstall();
    });

    it('rejects exchange and refresh without install auth headers', function () {
      $this->postJson(servicem8OAuthPath('exchange'), [
        'handoff' => 'missing-install-auth-handoff',
      ])->assertUnauthorized()
        ->assertJson(['message' => 'Unauthorized']);

      $this->postJson(servicem8OAuthPath('refresh'), [
        'refresh_token' => 'stale-refresh-token',
      ])->assertUnauthorized()
        ->assertJson(['message' => 'Unauthorized']);
    });

    it('completes callback exchange and refresh with install auth headers', function () {
      Http::fake([
        'api.freemius.com/*' => function ($request) {
          $url = $request->url();

          if (preg_match('#/installs/(\d+)/license#', $url) === 1) {
            return Http::response(freemiusLicensePayloadForFeature(), 200);
          }

          if (preg_match('#/installs/(\d+)(?:\.json)?#', $url, $matches) === 1) {
            return Http::response(freemiusInstallPayloadForFeature((int) $matches[1]), 200);
          }

          return Http::response('not found', 404);
        },
        config('servicem8.oauth_token_url') => Http::sequence()
          ->push([
            'access_token' => 'sm8-access-token',
            'refresh_token' => 'sm8-refresh-token',
            'expires_in' => 3600,
            'token_type' => 'Bearer',
          ], 200)
          ->push([
            'access_token' => 'sm8-access-token-refreshed',
            'refresh_token' => 'sm8-refresh-token-refreshed',
            'expires_in' => 3600,
            'token_type' => 'Bearer',
          ], 200),
      ]);

      $returnUrl = 'https://crm.example.com/oauth/done';
      $siteUrl = 'https://crm.example.com';
      $query = servicem8InstallConnectQuery($returnUrl, $siteUrl);

      $connectResponse = $this->get(servicem8OAuthPath('connect').'?'.http_build_query($query));

      $connectResponse->assertRedirect();
      parse_str((string) parse_url((string) $connectResponse->headers->get('Location'), PHP_URL_QUERY), $authorizeQuery);
      $state = $authorizeQuery['state'] ?? '';

      $callbackResponse = $this->get(servicem8OAuthPath('callback').'?'.http_build_query([
        'code' => 'auth-code-from-servicem8',
        'state' => $state,
      ]));

      $callbackResponse->assertRedirect();
      $callbackTarget = (string) $callbackResponse->headers->get('Location');

      parse_str((string) parse_url($callbackTarget, PHP_URL_QUERY), $callbackQuery);
      $handoff = $callbackQuery['handoff'] ?? '';

      $exchangePayload = ['handoff' => $handoff];
      $exchangeResponse = $this->postJson(
        servicem8OAuthPath('exchange'),
        $exchangePayload,
        zippioInstallAuthHeaders('POST', 'oauth/exchange', $exchangePayload),
      );

      $exchangeResponse->assertOk()
        ->assertJsonPath('data.access_token', 'sm8-access-token')
        ->assertJsonPath('data.refresh_token', 'sm8-refresh-token')
        ->assertJsonPath('data.expires_in', 3600);

      $refreshPayload = ['refresh_token' => 'sm8-refresh-token'];
      $refreshResponse = $this->postJson(
        servicem8OAuthPath('refresh'),
        $refreshPayload,
        zippioInstallAuthHeaders('POST', 'oauth/refresh', $refreshPayload),
      );

      $refreshResponse->assertOk()
        ->assertJsonPath('data.access_token', 'sm8-access-token-refreshed')
        ->assertJsonPath('data.refresh_token', 'sm8-refresh-token-refreshed');
    });

    it('returns stable error codes when refresh fails at ServiceM8', function () {
      Http::fake([
        'api.freemius.com/*' => function ($request) {
          if (preg_match('#/installs/(\d+)/license#', $request->url()) === 1) {
            return Http::response(freemiusLicensePayloadForFeature(), 200);
          }

          return Http::response(freemiusInstallPayloadForFeature(), 200);
        },
        config('servicem8.oauth_token_url') => Http::response([
          'error' => 'invalid_grant',
          'error_description' => 'Refresh token expired',
        ], 400),
      ]);

      $refreshPayload = ['refresh_token' => 'expired-refresh-token'];
      $response = $this->postJson(
        servicem8OAuthPath('refresh'),
        $refreshPayload,
        zippioInstallAuthHeaders('POST', 'oauth/refresh', $refreshPayload),
      );

      $response->assertStatus(401)
        ->assertJsonPath('code', 'invalid_refresh_token');
    });
  });

  describe('proxy error alerts', function () {
    beforeEach(function () {
      Notification::fake();
      Cache::flush();
      Config::set('mail.default', 'array');
      fakeFreemiusApiForInstall();

      $settings = ProxyAlertSetting::current();
      $settings->recipient_one = 'ops-one@example.com';
      $settings->recipient_two = 'ops-two@example.com';
      $settings->save();
    });

    function servicem8ConnectState(): string
    {
      $returnUrl = 'https://crm.example.com/oauth/done';
      $siteUrl = 'https://crm.example.com';
      $query = servicem8InstallConnectQuery($returnUrl, $siteUrl);

      $connectResponse = test()->get(servicem8OAuthPath('connect').'?'.http_build_query($query));
      $connectResponse->assertRedirect();
      parse_str((string) parse_url((string) $connectResponse->headers->get('Location'), PHP_URL_QUERY), $authorizeQuery);

      return (string) ($authorizeQuery['state'] ?? '');
    }

    it('alerts oauth_failure when authorization code exchange fails', function () {
      Http::fake([
        'api.freemius.com/*' => function ($request) {
          if (preg_match('#/installs/(\d+)/license#', $request->url()) === 1) {
            return Http::response(freemiusLicensePayloadForFeature(), 200);
          }

          return Http::response(freemiusInstallPayloadForFeature(), 200);
        },
        config('servicem8.oauth_token_url') => Http::response(['error' => 'invalid_grant'], 400),
      ]);

      $state = servicem8ConnectState();

      $response = $this->get(servicem8OAuthPath('callback').'?'.http_build_query([
        'code' => 'leaked-auth-code-value',
        'state' => $state,
      ]));

      $response->assertRedirect();
      expect((string) $response->headers->get('Location'))->toContain('servicem8_oauth=error');

      Notification::assertSentOnDemand(
        ProxyErrorAlertNotification::class,
        function (ProxyErrorAlertNotification $notification) {
          $html = $notification->toMail(new \stdClass)->render();

          return $notification->failureClass === 'oauth_failure'
            && $notification->endpoint === 'servicem8/oauth/callback'
            && $notification->safeMessage === 'ServiceM8 authorization code exchange failed.'
            && ! str_contains($html, 'leaked-auth-code-value');
        },
      );
    });

    it('alerts oauth_failure when the provider returns an error query', function () {
      $state = servicem8ConnectState();

      $response = $this->get(servicem8OAuthPath('callback').'?'.http_build_query([
        'error' => 'access_denied',
        'error_description' => 'User denied the request',
        'state' => $state,
      ]));

      $response->assertRedirect();

      Notification::assertSentOnDemand(
        ProxyErrorAlertNotification::class,
        function (ProxyErrorAlertNotification $notification) {
          $html = $notification->toMail(new \stdClass)->render();

          return $notification->failureClass === 'oauth_failure'
            && $notification->safeMessage === 'ServiceM8 authorization was rejected.'
            && ! str_contains($html, 'access_denied')
            && ! str_contains($html, 'User denied the request');
        },
      );
    });

    it('does not alert on invalid connect signature', function () {
      $returnUrl = 'https://crm.example.com/done';
      $siteUrl = 'https://crm.example.com';
      $query = servicem8InstallConnectQuery($returnUrl, $siteUrl);
      $query['sig'] = str_repeat('a', 64);

      $this->get(servicem8OAuthPath('connect').'?'.http_build_query($query))->assertForbidden();

      Notification::assertNothingSent();
    });
  });
});
