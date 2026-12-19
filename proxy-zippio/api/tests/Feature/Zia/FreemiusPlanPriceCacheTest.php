<?php

use App\Services\FreemiusPlanPriceCache;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;

describe('Freemius plan price cache', function () {
  beforeEach(function () {
    Config::set('freemius.product_id', 37299);
    Config::set('freemius.api.bearer_token', 'bearer-test');
    Config::set('freemius.api.base_url', 'https://api.freemius.com');
    Cache::flush();
  });

  it('stores monthly and yearly prices after a successful Freemius fetch', function () {
    Http::fake([
      'api.freemius.com/v1/products/37299/plans.json' => Http::response([
        'plans' => [
          [
            'name' => 'Pro',
            'pricing' => [
              [
                'monthly_price' => 29,
                'annual_price' => 290,
                'currency' => 'usd',
              ],
            ],
          ],
        ],
      ], 200),
    ]);

    $cache = app(FreemiusPlanPriceCache::class);
    $prices = $cache->resolveForPrompt();

    expect($prices)->toMatchArray([
      'monthly' => 29.0,
      'yearly' => 290.0,
      'currency' => 'usd',
    ])
      ->and($prices['source'])->toBe('live');

    $cached = Cache::get(FreemiusPlanPriceCache::CACHE_KEY);
    expect($cached)->toBeArray()
      ->and($cached['monthly'])->toBe(29.0);

    expect(Cache::get(FreemiusPlanPriceCache::STALE_CACHE_KEY))->toMatchArray($cached);
  });

  it('serves a warm cache without calling Freemius', function () {
    Cache::put(FreemiusPlanPriceCache::CACHE_KEY, [
      'monthly' => 25.0,
      'yearly' => 250.0,
      'currency' => 'usd',
      'fetched_at' => now()->subHour()->toIso8601String(),
    ], now()->addDay());

    Http::fake([
      'api.freemius.com/*' => Http::response('error', 503),
    ]);

    $cache = app(FreemiusPlanPriceCache::class);
    $prices = $cache->resolveForPrompt();

    expect($prices)->toMatchArray([
      'monthly' => 25.0,
      'yearly' => 250.0,
      'currency' => 'usd',
      'source' => 'cache',
    ]);

    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'api.freemius.com'));
  });

  it('returns the last cached prices when Freemius is down', function () {
    Cache::forget(FreemiusPlanPriceCache::CACHE_KEY);
    Cache::forever(FreemiusPlanPriceCache::STALE_CACHE_KEY, [
      'monthly' => 25.0,
      'yearly' => 250.0,
      'currency' => 'usd',
      'fetched_at' => now()->subDays(40)->toIso8601String(),
    ]);

    Http::fake([
      'api.freemius.com/v1/products/37299/plans.json' => Http::response('error', 503),
    ]);

    $cache = app(FreemiusPlanPriceCache::class);
    $prices = $cache->resolveForPrompt();

    expect($prices)->toMatchArray([
      'monthly' => 25.0,
      'yearly' => 250.0,
      'currency' => 'usd',
      'source' => 'cache',
    ]);
  });
});