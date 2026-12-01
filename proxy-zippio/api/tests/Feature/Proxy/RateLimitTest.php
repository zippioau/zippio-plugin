<?php

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;

describe('proxy tenant rate limiting', function () {
  beforeEach(function () {
    Config::set('zippio.rate_limit_per_install_per_minute', 2);

    configureZippioInstallAuthForFeatureTests();
    configureGoogleApiSettings();

    fakeFreemiusApiForInstall();

    Http::fake([
      config('google_maps.places_autocomplete_url') => Http::response([
        'suggestions' => [
          [
            'placePrediction' => [
              'placeId' => 'ChIJ',
              'text' => ['text' => 'Paris, France'],
            ],
          ],
        ],
      ], 200),
    ]);
  });

  it('isolates rate limits per install id under the same ip', function () {
    $payload = ['input' => 'Paris'];

    $installA = 11_111;
    $installB = 22_222;

    $this->postJson(
      proxyGooglePath('autocomplete'),
      $payload,
      zippioInstallAuthHeaders('POST', 'autocomplete', $payload, $installA),
    )->assertOk();

    $this->postJson(
      proxyGooglePath('autocomplete'),
      $payload,
      zippioInstallAuthHeaders('POST', 'autocomplete', $payload, $installA),
    )->assertOk();

    $this->postJson(
      proxyGooglePath('autocomplete'),
      $payload,
      zippioInstallAuthHeaders('POST', 'autocomplete', $payload, $installA),
    )->assertStatus(429);

    $this->postJson(
      proxyGooglePath('autocomplete'),
      $payload,
      zippioInstallAuthHeaders('POST', 'autocomplete', $payload, $installB),
    )->assertOk();
  });
});
