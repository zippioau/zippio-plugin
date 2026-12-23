<?php

use App\Support\TrustedProxies;

describe('TrustedProxies', function () {
  it('trusts all proxies when APP_ENV is local', function () {
    expect(TrustedProxies::resolveAt('local', null))->toBe('*')
      ->and(TrustedProxies::resolveAt('local', ''))->toBe('*');
  });

  it('does not trust proxies in non-local env without TRUSTED_PROXIES', function () {
    expect(TrustedProxies::resolveAt('production', null))->toBeNull()
      ->and(TrustedProxies::resolveAt('production', ''))->toBeNull()
      ->and(TrustedProxies::resolveAt('testing', null))->toBeNull();
  });

  it('parses TRUSTED_PROXIES for non-local environments', function () {
    expect(TrustedProxies::resolveAt('production', '*'))->toBe('*')
      ->and(TrustedProxies::resolveAt('staging', '127.0.0.1, 10.0.0.1'))->toBe(['127.0.0.1', '10.0.0.1']);
  });

  it('wires resolveAt into bootstrap middleware registration', function () {
    $bootstrap = file_get_contents(base_path('bootstrap/app.php'));

    expect($bootstrap)->toContain('TrustedProxies::resolveAt')
      ->and($bootstrap)->toContain('trustProxies');
  });
});