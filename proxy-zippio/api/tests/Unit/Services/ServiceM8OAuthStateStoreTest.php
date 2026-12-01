<?php

use App\Services\ServiceM8OAuthStateStore;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;

describe('ServiceM8OAuthStateStore', function () {
  beforeEach(function () {
    Config::set('cache.default', 'array');
    Cache::flush();
    Config::set('servicem8.state_ttl_seconds', 600);
    $this->store = app(ServiceM8OAuthStateStore::class);
  });

  it('persists install_id in oauth state payload when provided', function () {
    $state = 'test-oauth-state-token';

    $this->store->put($state, 'https://crm.example', 'https://crm.example/done', 12345);

    $payload = $this->store->get($state);

    expect($payload)->not->toBeNull()
      ->and($payload['install_id'] ?? null)->toBe(12345)
      ->and($payload['site_url'])->toBe('https://crm.example')
      ->and($payload['return_url'])->toBe('https://crm.example/done');
  });

  it('omits install_id when not provided', function () {
    $state = 'legacy-oauth-state-token';

    $this->store->put($state, 'https://crm.example', 'https://crm.example/done');

    $payload = $this->store->get($state);

    expect($payload)->not->toBeNull()
      ->and($payload)->not->toHaveKey('install_id');
  });
});
