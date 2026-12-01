<?php

use App\Services\ServiceM8OAuthHandoffStore;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;

describe('ServiceM8 OAuth handoff binding', function () {
  beforeEach(function () {
    Config::set('cache.default', 'array');
    Cache::flush();
    configureZippioInstallAuthForFeatureTests();
    configureServiceM8Settings(['oauth_enabled' => true]);
    fakeFreemiusApiForInstall();
  });

  // AUDIT P0-3: exchange does not verify the authenticated install started OAuth.
  it('redeems a handoff with install auth from a different Freemius install than connect used', function () {
    $handoff = app(ServiceM8OAuthHandoffStore::class)->issue([
      'access_token' => 'sm8-access-from-original-flow',
      'refresh_token' => 'sm8-refresh-from-original-flow',
      'expires_in' => 3600,
      'token_type' => 'Bearer',
    ]);

    $exchangePayload = ['handoff' => $handoff];
    $otherInstallId = 67890;
    $otherSiteUrl = 'https://other-crm.example.com';

    $response = $this->postJson(
      servicem8OAuthPath('exchange'),
      $exchangePayload,
      zippioInstallAuthHeaders(
        'POST',
        'oauth/exchange',
        $exchangePayload,
        $otherInstallId,
        $otherSiteUrl,
        'sk_other_install_secret',
      ),
    );

    $response->assertOk()
      ->assertJsonPath('data.access_token', 'sm8-access-from-original-flow');
  });
});