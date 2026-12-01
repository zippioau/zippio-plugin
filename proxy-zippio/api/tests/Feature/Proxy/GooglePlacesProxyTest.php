<?php

use App\Models\GoogleApiSetting;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;

describe('Google Places proxy', function () {
  beforeEach(function () {
    configureZippioInstallAuthForFeatureTests();
    configureGoogleApiSettings();
    fakeFreemiusApiForInstall();
  });

  it('returns autocomplete results from Google', function () {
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
    $response = $this->postJson(proxyGooglePath('autocomplete'), $payload, googlePlacesAuthHeaders('autocomplete', $payload));

    $response->assertOk()
      ->assertJsonPath('status', 'OK')
      ->assertJsonPath('predictions.0.description', 'Paris, France');
  });

  it('forwards country filter to Google autocomplete', function () {
    $googleUrl = (string) config('google_maps.places_autocomplete_url');
    fakeHttpWithFreemiusForProxy([
      $googleUrl => Http::response(['suggestions' => []], 200),
    ]);

    $payload = ['input' => 'Paris', 'country' => 'FR'];
    $this->postJson(proxyGooglePath('autocomplete'), $payload, googlePlacesAuthHeaders('autocomplete', $payload))->assertOk();

    Http::assertSent(function ($request) use ($googleUrl) {
      return str_starts_with($request->url(), $googleUrl)
        && ($request->data()['includedRegionCodes'] ?? null) === ['FR'];
    });
  });

  it('forwards sessionToken to Google autocomplete', function () {
    $googleUrl = (string) config('google_maps.places_autocomplete_url');
    fakeHttpWithFreemiusForProxy([
      $googleUrl => Http::response(['suggestions' => []], 200),
    ]);

    $sessionToken = 'session-token-uuid-for-billing';

    $payload = ['input' => 'Paris', 'sessionToken' => $sessionToken];
    $this->postJson(proxyGooglePath('autocomplete'), $payload, googlePlacesAuthHeaders('autocomplete', $payload))->assertOk();

    Http::assertSent(function ($request) use ($sessionToken, $googleUrl) {
      return str_starts_with($request->url(), $googleUrl)
        && ($request->data()['sessionToken'] ?? null) === $sessionToken;
    });
  });

  it('forwards sessionToken to Google place details', function () {
    $sessionToken = 'session-token-uuid-for-billing';
    $detailsBase = config('google_maps.places_details_url').'/ChIJ';

    fakeHttpWithFreemiusForProxy([
      $detailsBase => Http::response([
        'id' => 'places/ChIJ',
        'formattedAddress' => 'Paris, France',
      ], 200),
    ]);

    $payload = ['place_id' => 'ChIJ', 'sessionToken' => $sessionToken];
    $this->postJson(proxyGooglePath('place-details'), $payload, googlePlacesAuthHeaders('place-details', $payload))->assertOk();

    Http::assertSent(function ($request) use ($sessionToken) {
      return str_starts_with($request->url(), config('google_maps.places_details_url').'/ChIJ')
        && ($request->data()['sessionToken'] ?? null) === $sessionToken;
    });
  });

  it('validates autocomplete sessionToken length', function () {
    $payload = ['input' => 'Paris', 'sessionToken' => str_repeat('a', 65)];
    $response = $this->postJson(proxyGooglePath('autocomplete'), $payload, googlePlacesAuthHeaders('autocomplete', $payload));

    $response->assertUnprocessable()
      ->assertJsonValidationErrors(['sessionToken']);
  });

  it('returns bad gateway when Google place details fails', function () {
    Http::fake([
      config('google_maps.places_details_url').'/ChIJ' => Http::response('upstream error', 500),
    ]);

    $payload = ['place_id' => 'ChIJ'];
    $response = $this->postJson(proxyGooglePath('place-details'), $payload, googlePlacesAuthHeaders('place-details', $payload));

    $response->assertStatus(502)
      ->assertJson([
        'message' => 'Address service is temporarily unavailable. Please try again later.',
      ]);
  });

  it('validates place details place_id', function () {
    $response = $this->postJson(proxyGooglePath('place-details'), [], googlePlacesAuthHeaders('place-details', []));

    $response->assertUnprocessable()
      ->assertJsonValidationErrors(['place_id']);
  });

  it('returns place details from Google', function () {
    Http::fake([
      config('google_maps.places_details_url').'/ChIJ' => Http::response([
        'id' => 'places/ChIJ',
        'formattedAddress' => 'Paris, France',
      ], 200),
    ]);

    $payload = ['place_id' => 'ChIJ'];
    $response = $this->postJson(proxyGooglePath('place-details'), $payload, googlePlacesAuthHeaders('place-details', $payload));

    $response->assertOk()
      ->assertJsonPath('result.formatted_address', 'Paris, France');
  });

  it('returns forbidden when Google Places is disabled for autocomplete', function () {
    configureGoogleApiSettings(['places_enabled' => false]);

    $payload = ['input' => 'Paris'];
    $response = $this->postJson(proxyGooglePath('autocomplete'), $payload, googlePlacesAuthHeaders('autocomplete', $payload));

    $response->assertForbidden()
      ->assertJson(['message' => 'Google Places is disabled']);
  });

  it('returns forbidden when Google Places is disabled for place details', function () {
    configureGoogleApiSettings(['places_enabled' => false]);

    $payload = ['place_id' => 'ChIJ'];
    $response = $this->postJson(proxyGooglePath('place-details'), $payload, googlePlacesAuthHeaders('place-details', $payload));

    $response->assertForbidden()
      ->assertJson(['message' => 'Google Places is disabled']);
  });

  it('does not expose the removed compute-routes endpoint', function () {
    $response = $this->postJson(proxyGooglePath('compute-routes'), [], googlePlacesAuthHeaders('compute-routes', []));

    $response->assertNotFound();
  });

  it('returns service unavailable when Google API key is missing', function () {
    configureGoogleApiSettings(['google_api_key' => null]);

    $payload = ['input' => 'Paris'];
    $response = $this->postJson(proxyGooglePath('autocomplete'), $payload, googlePlacesAuthHeaders('autocomplete', $payload));

    $response->assertStatus(503)
      ->assertJson(['message' => 'Google API is not configured']);
  });

  it('returns bad gateway when Google autocomplete fails', function () {
    Http::fake([
      config('google_maps.places_autocomplete_url') => Http::response('upstream error', 500),
    ]);

    $payload = ['input' => 'Paris'];
    $response = $this->postJson(proxyGooglePath('autocomplete'), $payload, googlePlacesAuthHeaders('autocomplete', $payload));

    $response->assertStatus(502)
      ->assertJson([
        'message' => 'Address service is temporarily unavailable. Please try again later.',
      ]);
  });

  it('returns service unavailable when Google rejects the API key', function () {
    Http::fake([
      config('google_maps.places_autocomplete_url') => Http::response([
        'error' => [
          'code' => 400,
          'message' => 'API key not valid. Please pass a valid API key.',
          'status' => 'INVALID_ARGUMENT',
        ],
      ], 400),
    ]);

    $payload = ['input' => 'Paris'];
    $response = $this->postJson(proxyGooglePath('autocomplete'), $payload, googlePlacesAuthHeaders('autocomplete', $payload));

    $response->assertStatus(503)
      ->assertJson(['message' => 'Google API is not configured']);
  });

  it('strips Google API keys from autocomplete responses', function () {
    $placesKey = 'google-api-key-value-here';
    configureGoogleApiSettings(['google_api_key' => $placesKey]);

    Http::fake([
      config('google_maps.places_autocomplete_url') => Http::response([
        'suggestions' => [
          [
            'placePrediction' => [
              'placeId' => 'ChIJ',
              'text' => ['text' => 'Signed url with '.$placesKey],
            ],
          ],
        ],
      ], 200),
    ]);

    $payload = ['input' => 'Paris'];
    $response = $this->postJson(proxyGooglePath('autocomplete'), $payload, googlePlacesAuthHeaders('autocomplete', $payload));

    $response->assertOk();
    expect($response->json('predictions.0.description'))->not->toContain($placesKey);
  });

  it('validates autocomplete input', function () {
    $response = $this->postJson(proxyGooglePath('autocomplete'), [], googlePlacesAuthHeaders('autocomplete', []));

    $response->assertUnprocessable()
      ->assertJsonValidationErrors(['input']);
  });

  it('strips Google API keys from place details responses', function () {
    $placesKey = 'google-api-key-value-here';
    configureGoogleApiSettings(['google_api_key' => $placesKey]);

    Http::fake([
      config('google_maps.places_details_url').'/ChIJ' => Http::response([
        'id' => 'places/ChIJ',
        'formattedAddress' => 'Signed url with '.$placesKey,
      ], 200),
    ]);

    $payload = ['place_id' => 'ChIJ'];
    $response = $this->postJson(proxyGooglePath('place-details'), $payload, googlePlacesAuthHeaders('place-details', $payload));

    $response->assertOk();
    expect($response->json('result.formatted_address'))->not->toContain($placesKey);
  });
});
