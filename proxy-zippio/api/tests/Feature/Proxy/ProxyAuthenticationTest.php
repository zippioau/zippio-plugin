<?php

use Illuminate\Support\Facades\Http;

describe('install auth on Google Places proxy', function () {
  beforeEach(function () {
    configureZippioInstallAuthForFeatureTests();
    configureGoogleApiSettings();
  });

  it('rejects autocomplete without install auth headers', function () {
    $response = $this->postJson(proxyGooglePath('autocomplete'), ['input' => 'Paris']);

    $response->assertUnauthorized()
      ->assertJson(['message' => 'Unauthorized']);
  });

  it('rejects place details without install auth headers', function () {
    $response = $this->postJson(proxyGooglePath('place-details'), ['place_id' => 'ChIJ']);

    $response->assertUnauthorized()
      ->assertJson(['message' => 'Unauthorized']);
  });

  it('accepts autocomplete with valid install auth headers', function () {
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

    $payload = ['input' => 'Paris'];

    $this->postJson(
      proxyGooglePath('autocomplete'),
      $payload,
      googlePlacesAuthHeaders('autocomplete', $payload),
    )->assertOk()
      ->assertJsonPath('status', 'OK');
  });
});
