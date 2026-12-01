<?php

use App\Services\ServiceM8OAuthHandoffStore;
use Illuminate\Support\Facades\Cache;

describe('ServiceM8OAuthHandoffStore', function () {
  beforeEach(function () {
    Cache::flush();
    $this->store = app(ServiceM8OAuthHandoffStore::class);
  });

  it('issues a handoff code and returns the token payload once', function () {
    $payload = [
      'access_token' => 'access-token-value',
      'refresh_token' => 'refresh-token-value',
      'expires_in' => 3600,
      'scope' => 'read_customers',
    ];

    $code = $this->store->issue($payload);

    expect($code)->toHaveLength(64)
      ->and($this->store->consume($code))->toBe($payload)
      ->and($this->store->consume($code))->toBeNull();
  });

  it('returns null when consuming an unknown code', function () {
    expect($this->store->consume('missing-code'))->toBeNull();
  });
});
