<?php

use App\Services\FreemiusApiClient;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;

describe('FreemiusApiClient', function () {
  beforeEach(function () {
    Config::set('freemius.api.bearer_token', 'bearer-test');
    Config::set('freemius.api.base_url', 'https://api.freemius.com');
    $this->client = new FreemiusApiClient;
  });

  it('unwraps nested install payloads', function () {
    Http::fake([
      'api.freemius.com/*' => Http::response([
        'install' => [
          'id' => '12345',
          'url' => 'https://crm.example.com',
          'secret_key' => 'sk_install',
          'license_id' => '99',
        ],
      ], 200),
    ]);

    $install = $this->client->getInstall(37299, 12345);

    expect($install)->toBeArray()
      ->and($install['secret_key'] ?? null)->toBe('sk_install');
  });

  it('returns null when bearer token is not configured', function () {
    Config::set('freemius.api.bearer_token', '');

    $install = $this->client->getInstall(37299, 12345);

    expect($install)->toBeNull();
    Http::assertNothingSent();
  });

  it('loads license by install license_id when bearer auth is configured', function () {
    Http::fake([
      'api.freemius.com/v1/products/37299/installs/12345.json' => Http::response([
        'id' => '12345',
        'url' => 'https://crm.example.com',
        'secret_key' => 'sk_install',
        'license_id' => '99',
      ], 200),
      'api.freemius.com/v1/products/37299/installs/12345/licenses.json' => Http::response([
        'licenses' => [
          [
            'id' => '99',
            'is_cancelled' => false,
            'expiration' => null,
          ],
        ],
      ], 200),
    ]);

    $install = $this->client->getInstall(37299, 12345);
    $license = $this->client->getInstallLicense(37299, 12345, '0123456789abcdef0123456789abcdef', $install);

    expect($license)->toBeArray()
      ->and($license['is_cancelled'] ?? null)->toBeFalse();

    Http::assertSent(fn ($request) => str_contains($request->url(), '/licenses.json'));
  });
});
