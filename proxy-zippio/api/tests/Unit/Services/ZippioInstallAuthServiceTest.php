<?php

use App\Services\ZippioInstallAuthFailure;
use App\Services\ZippioInstallAuthService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;

describe('ZippioInstallAuthService', function () {
  beforeEach(function () {
    Config::set('cache.default', 'array');
    Cache::flush();

    Config::set('zippio.install_auth_ttl_seconds', 300);
    Config::set('zippio.install_auth_cache_seconds', 0);
    Config::set('zippio.install_auth_replay_cache_seconds', 0);

    Config::set('freemius.product_id', 9001);
    Config::set('freemius.api.bearer_token', 'bearer-test');
    Config::set('freemius.api.base_url', 'https://api.freemius.com');

    $this->service = app(ZippioInstallAuthService::class);
  });

  it('hashes the empty JSON array body differently from an empty string', function () {
    expect($this->service->bodySha256Hex('[]'))
      ->not->toBe($this->service->bodySha256Hex(''));
  });

  it('builds the install auth canonical string', function () {
    $body = '{"handoff":"abc"}';

    expect($this->service->canonicalString(
      'POST',
      '/oauth/exchange',
      $body,
      1_700_000_000,
      '12345',
      'https://crm.example',
    ))->toBe(implode("\n", [
      'POST',
      'oauth/exchange',
      hash('sha256', $body),
      '1700000000',
      '12345',
      'https://crm.example',
    ]));
  });

  it('rejects timestamps outside the configured skew window', function () {
    $timestamp = time() - 301;
    $input = validInstallAuthInput($timestamp);

    Http::fake([
      'api.freemius.com/*' => Http::sequence()
        ->push(freemiusInstallPayload())
        ->push(freemiusLicensePayload()),
    ]);

    $result = $this->service->validate($input);

    expect($result->ok)->toBeFalse()
      ->and($result->failure)->toBe(ZippioInstallAuthFailure::Expired);
  });

  it('rejects a bad signature', function () {
    $input = validInstallAuthInput(time(), signatureOverride: 'deadbeef');

    Http::fake([
      'api.freemius.com/*' => Http::sequence()
        ->push(freemiusInstallPayload())
        ->push(freemiusLicensePayload()),
    ]);

    $result = $this->service->validate($input);

    expect($result->ok)->toBeFalse()
      ->and($result->failure)->toBe(ZippioInstallAuthFailure::Unauthorized);
  });

  it('rejects cancelled licenses', function () {
    $input = validInstallAuthInput(time());

    Http::fake([
      'api.freemius.com/*' => Http::sequence()
        ->push(freemiusInstallPayload())
        ->push(freemiusLicensePayload(['is_cancelled' => true])),
    ]);

    $result = $this->service->validate($input);

    expect($result->ok)->toBeFalse()
      ->and($result->failure)->toBe(ZippioInstallAuthFailure::LicenseRequired);
  });

  it('rejects expired licenses', function () {
    $input = validInstallAuthInput(time());

    Http::fake([
      'api.freemius.com/*' => Http::sequence()
        ->push(freemiusInstallPayload())
        ->push(freemiusLicensePayload(['expiration' => time() - 3600])),
    ]);

    $result = $this->service->validate($input);

    expect($result->ok)->toBeFalse()
      ->and($result->failure)->toBe(ZippioInstallAuthFailure::LicenseRequired);
  });

  it('accepts an uncancelled trial licence with a future expiration', function () {
    $input = validInstallAuthInput(time());

    Http::fake([
      'api.freemius.com/*' => Http::sequence()
        ->push(freemiusInstallPayload())
        ->push(freemiusLicensePayload([
          'is_trial' => true,
          'expiration' => gmdate('Y-m-d H:i:s', time() + 7 * 86_400),
        ])),
    ]);

    $result = $this->service->validate($input);

    expect($result->ok)->toBeTrue()
      ->and($result->context?->installId)->toBe(12345);
  });

  it('accepts a matching signature for a fresh timestamp', function () {
    $input = validInstallAuthInput(time());

    Http::fake([
      'api.freemius.com/*' => Http::sequence()
        ->push(freemiusInstallPayload())
        ->push(freemiusLicensePayload()),
    ]);

    $result = $this->service->validate($input);

    expect($result->ok)->toBeTrue()
      ->and($result->context?->installId)->toBe(12345)
      ->and($result->context?->productId)->toBe(9001)
      ->and($result->context?->siteUrl)->toBe('https://crm.example');
  });

  it('calls Freemius install and license APIs on validate when success cache is disabled', function () {
    Config::set('zippio.install_auth_cache_seconds', 0);

    Http::fake([
      'api.freemius.com/*' => Http::sequence()
        ->push(freemiusInstallPayload())
        ->push(freemiusLicensePayload()),
    ]);

    $this->service->validate(validInstallAuthInput(time()));

    Http::assertSentCount(2);
    Http::assertSent(fn ($request) => str_contains($request->url(), '/installs/12345'));
    Http::assertSent(fn ($request) => str_contains($request->url(), '/license'));
  });

  it('returns success cache hit on a repeated valid request when cache TTLs are enabled', function () {
    Config::set('zippio.install_auth_cache_seconds', 120);
    Config::set('zippio.install_auth_replay_cache_seconds', 300);

    $input = validInstallAuthInput(time());

    Http::fake([
      'api.freemius.com/*' => Http::sequence()
        ->push(freemiusInstallPayload())
        ->push(freemiusLicensePayload()),
    ]);

    $first = $this->service->validate($input);
    expect($first->ok)->toBeTrue();

    Http::fake([
      'api.freemius.com/*' => Http::response('should not be called', 500),
    ]);

    $second = $this->service->validate($input);

    expect($second->ok)->toBeTrue()
      ->and($second->context?->installId)->toBe(12345)
      ->and($second->context?->productId)->toBe(9001)
      ->and($second->context?->siteUrl)->toBe('https://crm.example');

    Http::assertSentCount(0);
  });

  it('validates GET oauth connect query parameters', function () {
    $returnUrl = 'https://crm.example/oauth/done';
    $siteUrl = 'https://crm.example';
    $timestamp = time();
    $query = servicem8InstallConnectQueryForUnit($returnUrl, $siteUrl, $timestamp);

    Http::fake([
      'api.freemius.com/*' => Http::sequence()
        ->push(freemiusInstallPayload())
        ->push(freemiusLicensePayload()),
    ]);

    $result = $this->service->validateConnectQuery($query);

    expect($result->ok)->toBeTrue()
      ->and($result->context?->installId)->toBe(12345);
  });

  it('rejects when claimed site url does not match the install url', function () {
    $input = validInstallAuthInput(time());
    $input['site_url'] = 'https://other.example';

    $canonical = $this->service->canonicalString(
      $input['method'],
      $input['path'],
      $input['raw_body'],
      $input['timestamp'],
      (string) $input['install_id'],
      $input['site_url'],
    );
    $input['signature'] = $this->service->signCanonicalString($canonical, 'sk_install_secret_for_tests');

    Http::fake([
      'api.freemius.com/*' => Http::sequence()
        ->push(freemiusInstallPayload())
        ->push(freemiusLicensePayload()),
    ]);

    $result = $this->service->validate($input);

    expect($result->ok)->toBeFalse()
      ->and($result->failure)->toBe(ZippioInstallAuthFailure::SiteMismatch);
  });

  it('rejects a product id that does not match the configured product', function () {
    $input = validInstallAuthInput(time());
    $input['product_id'] = 99999;

    $canonical = $this->service->canonicalString(
      $input['method'],
      $input['path'],
      $input['raw_body'],
      $input['timestamp'],
      (string) $input['install_id'],
      $input['site_url'],
    );
    $input['signature'] = $this->service->signCanonicalString($canonical, 'sk_install_secret_for_tests');

    $result = $this->service->validate($input);

    expect($result->ok)->toBeFalse()
      ->and($result->failure)->toBe(ZippioInstallAuthFailure::Unauthorized);
  });
});

/**
 * @return array<string, mixed>
 */
/**
 * @return array<string, mixed>
 */
function servicem8InstallConnectQueryForUnit(string $returnUrl, string $siteUrl, int $timestamp): array
{
  $installId = 12345;
  $installUid = '0123456789abcdef0123456789abcdef';
  $installSecret = 'sk_install_secret_for_tests';

  $service = app(ZippioInstallAuthService::class);
  $canonical = $service->canonicalString(
    'GET',
    'oauth/connect',
    '',
    $timestamp,
    (string) $installId,
    $siteUrl,
  );

  return [
    'return_url' => $returnUrl,
    'site_url' => $siteUrl,
    'ts' => $timestamp,
    'sig' => $service->signCanonicalString($canonical, $installSecret),
    'install_id' => $installId,
    'install_uid' => $installUid,
  ];
}

function validInstallAuthInput(int $timestamp, ?string $signatureOverride = null): array
{
  $productId = 9001;
  $installId = 12345;
  $installUid = '0123456789abcdef0123456789abcdef';
  $siteUrl = 'https://crm.example';
  $rawBody = '{"handoff":"abc"}';
  $installSecret = 'sk_install_secret_for_tests';

  $service = app(ZippioInstallAuthService::class);
  $canonical = $service->canonicalString(
    'POST',
    'oauth/exchange',
    $rawBody,
    $timestamp,
    (string) $installId,
    $siteUrl,
  );
  $signature = $signatureOverride ?? $service->signCanonicalString($canonical, $installSecret);

  return [
    'method' => 'POST',
    'path' => 'oauth/exchange',
    'raw_body' => $rawBody,
    'product_id' => $productId,
    'install_id' => $installId,
    'install_uid' => $installUid,
    'site_url' => $siteUrl,
    'timestamp' => $timestamp,
    'signature' => $signature,
  ];
}

/**
 * @return array<string, mixed>
 */
function freemiusInstallPayload(): array
{
  return [
    'id' => '12345',
    'url' => 'https://crm.example',
    'secret_key' => 'sk_install_secret_for_tests',
  ];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function freemiusLicensePayload(array $overrides = []): array
{
  return array_merge([
    'is_cancelled' => false,
    'expiration' => null,
  ], $overrides);
}
