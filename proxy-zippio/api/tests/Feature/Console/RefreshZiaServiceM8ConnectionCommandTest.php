<?php

use App\Models\ZiaServiceM8Connection;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;

describe('zia:refresh-servicem8-connection command', function () {
  beforeEach(function () {
    Config::set('external.route_prefix', 'api/external');
    configureServiceM8Settings([
      'oauth_enabled' => true,
      'app_id' => 'sm8-app-id',
      'client_secret' => 'sm8-client-secret',
    ]);
  });

  it('no-ops when ServiceM8 is not connected', function () {
    Http::fake();

    $this->artisan('zia:refresh-servicem8-connection')->assertSuccessful();

    Http::assertNothingSent();
    expect(ZiaServiceM8Connection::current()->isConnected())->toBeFalse();
  });

  it('skips refresh when the access token is still fresh', function () {
    Http::fake();

    $connection = ZiaServiceM8Connection::current();
    $connection->fill([
      'access_token' => 'valid-access',
      'refresh_token' => 'refresh-value',
      'expires_at' => now()->addHour(),
    ]);
    $connection->save();

    $this->artisan('zia:refresh-servicem8-connection')->assertSuccessful();

    Http::assertNothingSent();
    expect(ZiaServiceM8Connection::current()->access_token)->toBe('valid-access');
  });

  it('refreshes tokens when the access token is near or past expiry', function () {
    $connection = ZiaServiceM8Connection::current();
    $connection->fill([
      'access_token' => 'stale-access',
      'refresh_token' => 'refresh-value',
      'expires_at' => now()->subMinute(),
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

    $this->artisan('zia:refresh-servicem8-connection')->assertSuccessful();

    expect(ZiaServiceM8Connection::current()->access_token)->toBe('fresh-access');
  });

  it('clears the connection when refresh fails', function () {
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

    $this->artisan('zia:refresh-servicem8-connection')->assertSuccessful();

    expect(ZiaServiceM8Connection::current()->isConnected())->toBeFalse();
  });
});