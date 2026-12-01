<?php

describe('servicem8 config', function () {
  it('defines oauth callback path and token endpoints', function () {
    expect(config('servicem8.oauth_callback_path'))->toBe('servicem8/oauth/callback')
      ->and(config('servicem8.oauth_authorize_url'))->toBe('https://go.servicem8.com/oauth/authorize')
      ->and(config('servicem8.oauth_token_url'))->toBe('https://go.servicem8.com/oauth/access_token');
  });

  it('defines positive ttl values for oauth state and handoff codes', function () {
    expect(config('servicem8.state_ttl_seconds'))->toBeInt()->toBeGreaterThan(0)
      ->and(config('servicem8.handoff_code_ttl_seconds'))->toBeInt()->toBeGreaterThan(0)
      ->and(config('servicem8.connect_hmac_ttl_seconds'))->toBe(300);
  });
});
