<?php

use App\Models\ZiaServiceM8Connection;
use App\Services\ZiaServiceM8OAuthService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;

describe('Zia operator ServiceM8 connection API', function () {
  beforeEach(function () {
    Config::set('app.url', 'https://proxy.example.com');
    Config::set('app.frontend_url', 'https://proxy.example.com');
    Config::set('external.route_prefix', 'api/external');
    Config::set('cache.default', 'array');
    Cache::flush();
    seedRolesAndPermissions();
    configureServiceM8Settings([
      'oauth_enabled' => true,
      'app_id' => 'sm8-app-id',
      'client_secret' => 'sm8-client-secret',
    ]);
  });

  it('requires authentication to view connection status', function () {
    $response = $this->getJson('/api/zia-servicem8-connection');

    $response->assertUnauthorized();
  });

  it('reports disconnected when no tokens are stored', function () {
    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $response = $this->getJson('/api/zia-servicem8-connection');

    $response->assertOk()
      ->assertJsonPath('success', true)
      ->assertJsonPath('data.connected', false)
      ->assertJsonMissingPath('data.access_token');
  });

  it('returns an authorize URL with operator scopes for connect', function () {
    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $response = $this->postJson('/api/zia-servicem8-connection/connect', [
      'return_url' => 'https://proxy.example.com/settings/zia',
    ]);

    $response->assertOk()
      ->assertJsonPath('success', true);

    $authorizeUrl = (string) $response->json('data.authorize_url');
    expect($authorizeUrl)->toStartWith((string) config('servicem8.oauth_authorize_url'))
      ->and($authorizeUrl)->toContain('manage_customers')
      ->and($authorizeUrl)->toContain('create_jobs')
      ->and($authorizeUrl)->toContain('publish_job_notes')
      ->and($authorizeUrl)->toContain('manage_job_contacts')
      ->and($authorizeUrl)->not->toContain('manage_job_notes')
      ->and($authorizeUrl)->not->toContain('read_job_tags');
  });

  it('redirects back to settings when ServiceM8 rejects authorization', function () {
    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $connectResponse = $this->postJson('/api/zia-servicem8-connection/connect', [
      'return_url' => 'https://proxy.example.com/settings/zia',
    ]);

    $authorizeUrl = (string) $connectResponse->json('data.authorize_url');
    parse_str((string) parse_url($authorizeUrl, PHP_URL_QUERY), $queryParams);
    $state = $queryParams['state'] ?? '';

    $callbackResponse = $this->get('/api/external/zia-servicem8/oauth/callback?'.http_build_query([
      'error' => 'invalid_scope',
      'error_description' => 'An unsupported scope was requested',
      'state' => $state,
    ]));

    $callbackResponse->assertRedirect();
    $location = (string) $callbackResponse->headers->get('Location');
    expect($location)->toContain('zia_servicem8_oauth=error')
      ->and($location)->toContain('invalid_scope');
  });

  it('stores encrypted tokens after OAuth callback and reports connected', function () {
    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $connectResponse = $this->postJson('/api/zia-servicem8-connection/connect', [
      'return_url' => 'https://proxy.example.com/settings/zia',
    ]);

    $authorizeUrl = (string) $connectResponse->json('data.authorize_url');
    parse_str((string) parse_url($authorizeUrl, PHP_URL_QUERY), $queryParams);
    $state = $queryParams['state'] ?? '';

    Http::fake([
      'go.servicem8.com/oauth/access_token' => Http::response([
        'access_token' => 'operator-access-token',
        'refresh_token' => 'operator-refresh-token',
        'expires_in' => 3600,
        'token_type' => 'bearer',
      ], 200),
    ]);

    $callbackResponse = $this->get('/api/external/zia-servicem8/oauth/callback?'.http_build_query([
      'code' => 'oauth-code-value',
      'state' => $state,
    ]));

    $callbackResponse->assertRedirect('https://proxy.example.com/settings/zia');

    $connection = ZiaServiceM8Connection::current();
    expect($connection->isConnected())->toBeTrue()
      ->and($connection->access_token)->toBe('operator-access-token')
      ->and($connection->refresh_token)->toBe('operator-refresh-token');

    actingAsApiUser($user);
    $statusResponse = $this->getJson('/api/zia-servicem8-connection');
    $statusResponse->assertOk()
      ->assertJsonPath('data.connected', true)
      ->assertJsonMissingPath('data.access_token');
  });

  it('refreshes tokens before expiry', function () {
    $connection = ZiaServiceM8Connection::current();
    $connection->fill([
      'access_token' => 'stale-access',
      'refresh_token' => 'refresh-value',
      'expires_at' => now()->addMinute(),
    ]);
    $connection->save();

    Http::fake([
      'go.servicem8.com/oauth/access_token' => Http::response([
        'access_token' => 'fresh-access',
        'refresh_token' => 'refresh-value',
        'expires_in' => 7200,
        'token_type' => 'bearer',
      ], 200),
    ]);

    $service = app(ZiaServiceM8OAuthService::class);
    $token = $service->accessToken();

    expect($token)->toBe('fresh-access')
      ->and(ZiaServiceM8Connection::current()->access_token)->toBe('fresh-access');
  });

  it('refreshes connection when loading status and the access token is near expiry', function () {
    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $connection = ZiaServiceM8Connection::current();
    $connection->fill([
      'access_token' => 'stale-access',
      'refresh_token' => 'refresh-value',
      'expires_at' => now()->subMinutes(10),
    ]);
    $connection->save();

    Http::fake([
      'go.servicem8.com/oauth/access_token' => Http::response([
        'access_token' => 'fresh-access',
        'refresh_token' => 'refresh-value',
        'expires_in' => 3600,
        'token_type' => 'bearer',
      ], 200),
    ]);

    $response = $this->getJson('/api/zia-servicem8-connection');

    $response->assertOk()
      ->assertJsonPath('data.connected', true);

    expect(ZiaServiceM8Connection::current()->access_token)->toBe('fresh-access');
  });

  it('reports disconnected after status load when refresh fails', function () {
    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $connection = ZiaServiceM8Connection::current();
    $connection->fill([
      'access_token' => 'stale-access',
      'refresh_token' => 'refresh-value',
      'expires_at' => now()->subMinute(),
    ]);
    $connection->save();

    Http::fake([
      'go.servicem8.com/oauth/access_token' => Http::response([
        'error' => 'invalid_grant',
      ], 400),
    ]);

    $response = $this->getJson('/api/zia-servicem8-connection');

    $response->assertOk()
      ->assertJsonPath('data.connected', false);

    expect(ZiaServiceM8Connection::current()->isConnected())->toBeFalse();
  });

  it('keeps customer ServiceM8 connect using install-scoped signatures', function () {
    configureZippioInstallAuthForFeatureTests();
    fakeFreemiusApiForInstall();

    $returnUrl = 'https://crm.example.com/wp-admin/admin.php?page=oauth-done';
    $siteUrl = 'https://crm.example.com';
    $query = servicem8InstallConnectQuery($returnUrl, $siteUrl);

    $response = $this->get(servicem8OAuthPath('connect').'?'.http_build_query($query));

    $response->assertRedirect();
    $location = (string) $response->headers->get('Location');
    expect($location)->toContain('read_customers')
      ->and($location)->not->toContain('zia-servicem8');
  });
});