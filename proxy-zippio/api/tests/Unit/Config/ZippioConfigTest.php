<?php

describe('zippio config', function () {
  it('defines install auth ttl and proxy rate limit defaults', function () {
    expect(config('zippio.install_auth_ttl_seconds'))->toBeInt()->toBe(300)
      ->and(config('zippio.rate_limit_per_install_per_minute'))->toBeInt()->toBe(60)
      ->and(config('zippio.rate_limit_ip_per_minute'))->toBeInt()->toBe(30);
  });

  it('loads freemius product id from environment variables', function () {
    $freemius = config('zippio.freemius');

    expect($freemius)->toBeArray()
      ->and($freemius)->toHaveKeys(['product_id'])
      ->and($freemius['product_id'])->toBe(env('FREEMIUS_PRODUCT_ID'));
  });
});

describe('services freemius config', function () {
  it('exposes the same freemius structure as zippio config', function () {
    $fromServices = config('services.freemius');
    $fromZippio = config('zippio.freemius');

    expect($fromServices)->toBeArray()
      ->and($fromServices)->toHaveKeys(['product_id'])
      ->and($fromServices)->toEqual($fromZippio);
  });
});

describe('freemius api config', function () {
  it('loads bearer token and base url settings', function () {
    expect(config('freemius.api.bearer_token'))->toBe(env('FREEMIUS_API_BEARER_TOKEN', ''))
      ->and(config('freemius.api.base_url'))->toBeString()->not->toBe('');
  });
});
