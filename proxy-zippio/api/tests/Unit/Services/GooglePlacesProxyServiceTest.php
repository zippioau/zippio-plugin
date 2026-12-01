<?php

use App\Services\GooglePlacesProxyService;
use Illuminate\Support\Facades\Http;

describe('GooglePlacesProxyService', function () {
  it('calls Places API (New) autocomplete with input and API key header', function () {
    Http::fake([
      config('google_maps.places_autocomplete_url') => Http::response(['suggestions' => []], 200),
    ]);

    $service = app(GooglePlacesProxyService::class);
    $response = $service->autocomplete('Berlin', null, 'google-places-key');

    expect($response->successful())->toBeTrue()
      ->and($response->json('status'))->toBe('ZERO_RESULTS');

    Http::assertSent(function ($request) {
      return $request->url() === config('google_maps.places_autocomplete_url')
        && $request->method() === 'POST'
        && $request->data()['input'] === 'Berlin'
        && $request->header('X-Goog-Api-Key')[0] === 'google-places-key'
        && $request->header('X-Goog-FieldMask')[0] === config('google_maps.places_autocomplete_field_mask')
        && ! array_key_exists('includedRegionCodes', $request->data());
    });
  });

  it('adds included region codes when country is provided', function () {
    Http::fake([
      config('google_maps.places_autocomplete_url') => Http::response(['suggestions' => []], 200),
    ]);

    app(GooglePlacesProxyService::class)->autocomplete('Berlin', 'DE', 'google-places-key');

    Http::assertSent(fn ($request) => $request->data()['includedRegionCodes'] === ['DE']);
  });

  it('includes sessionToken in autocomplete body when provided', function () {
    Http::fake([
      config('google_maps.places_autocomplete_url') => Http::response(['suggestions' => []], 200),
    ]);

    app(GooglePlacesProxyService::class)->autocomplete('Berlin', null, 'google-places-key', 'billing-session-token');

    Http::assertSent(function ($request) {
      return $request->data()['sessionToken'] === 'billing-session-token';
    });
  });

  it('omits sessionToken from autocomplete when not provided', function () {
    Http::fake([
      config('google_maps.places_autocomplete_url') => Http::response(['suggestions' => []], 200),
    ]);

    app(GooglePlacesProxyService::class)->autocomplete('Berlin', null, 'google-places-key');

    Http::assertSent(fn ($request) => ! array_key_exists('sessionToken', $request->data()));
  });

  it('uppercases country codes and omits region filter for blank country', function () {
    Http::fake([
      config('google_maps.places_autocomplete_url') => Http::response(['suggestions' => []], 200),
    ]);

    $service = app(GooglePlacesProxyService::class);
    $service->autocomplete('Berlin', 'de', 'google-places-key');
    $service->autocomplete('Berlin', '', 'google-places-key');

    Http::assertSent(fn ($request) => ($request->data()['includedRegionCodes'] ?? null) === ['DE']);
    Http::assertSent(fn ($request) => $request->data()['input'] === 'Berlin'
      && ! array_key_exists('includedRegionCodes', $request->data()));
  });

  it('passes through failed upstream responses without legacy mapping', function () {
    Http::fake([
      config('google_maps.places_autocomplete_url') => Http::response('upstream error', 502),
    ]);

    $response = app(GooglePlacesProxyService::class)->autocomplete('Berlin', null, 'google-places-key');

    expect($response->failed())->toBeTrue()
      ->and($response->status())->toBe(502)
      ->and($response->body())->toBe('upstream error');
  });

  it('calls Places API (New) place details with configured field mask', function () {
    Http::fake([
      config('google_maps.places_details_url').'/place-123' => Http::response(['id' => 'places/place-123'], 200),
    ]);

    app(GooglePlacesProxyService::class)->placeDetails('place-123', 'google-places-key');

    Http::assertSent(function ($request) {
      return $request->url() === config('google_maps.places_details_url').'/place-123'
        && $request->method() === 'GET'
        && $request->header('X-Goog-Api-Key')[0] === 'google-places-key'
        && $request->header('X-Goog-FieldMask')[0] === config('google_maps.places_details_field_mask');
    });
  });

  it('appends sessionToken query parameter on place details when provided', function () {
    Http::fake([
      config('google_maps.places_details_url').'/place-123' => Http::response(['id' => 'places/place-123'], 200),
    ]);

    app(GooglePlacesProxyService::class)->placeDetails('place-123', 'google-places-key', 'billing-session-token');

    Http::assertSent(function ($request) {
      return str_starts_with($request->url(), config('google_maps.places_details_url').'/place-123')
        && ($request->data()['sessionToken'] ?? null) === 'billing-session-token';
    });
  });

  it('url-encodes place id in place details requests', function () {
    $placeId = 'ChIJ/special+id';
    $encodedPlaceId = rawurlencode($placeId);

    Http::fake([
      config('google_maps.places_details_url').'/'.$encodedPlaceId => Http::response([
        'id' => 'places/'.$placeId,
      ], 200),
    ]);

    app(GooglePlacesProxyService::class)->placeDetails($placeId, 'google-places-key');

    Http::assertSent(fn ($request) => $request->url() === config('google_maps.places_details_url').'/'.$encodedPlaceId);
  });

  it('resolves place id from place resource name when placeId is absent', function () {
    Http::fake([
      config('google_maps.places_autocomplete_url') => Http::response([
        'suggestions' => [
          [
            'placePrediction' => [
              'place' => 'places/ChIJ-from-resource',
              'text' => ['text' => 'Sydney NSW, Australia'],
            ],
          ],
        ],
      ], 200),
    ]);

    $response = app(GooglePlacesProxyService::class)->autocomplete('Sydney', null, 'google-places-key');

    expect($response->json('predictions.0.place_id'))->toBe('ChIJ-from-resource');
  });

  it('returns zero results when suggestions lack usable predictions', function () {
    Http::fake([
      config('google_maps.places_autocomplete_url') => Http::response([
        'suggestions' => [
          ['placePrediction' => ['text' => ['text' => 'Missing place id']]],
          ['notAPrediction' => true],
        ],
      ], 200),
    ]);

    $response = app(GooglePlacesProxyService::class)->autocomplete('Nowhere', null, 'google-places-key');

    expect($response->json())->toMatchArray([
      'status' => 'ZERO_RESULTS',
      'predictions' => [],
    ]);
  });

  it('maps autocomplete suggestions to legacy predictions', function () {
    Http::fake([
      config('google_maps.places_autocomplete_url') => Http::response([
        'suggestions' => [
          [
            'placePrediction' => [
              'placeId' => 'ChIJ',
              'text' => ['text' => 'Berlin, Germany'],
            ],
          ],
        ],
      ], 200),
    ]);

    $response = app(GooglePlacesProxyService::class)->autocomplete('Berlin', null, 'google-places-key');

    expect($response->json())->toMatchArray([
      'status' => 'OK',
      'predictions' => [
        ['description' => 'Berlin, Germany', 'place_id' => 'ChIJ'],
      ],
    ]);
  });

  it('maps place details to legacy result shape', function () {
    Http::fake([
      config('google_maps.places_details_url').'/ChIJ' => Http::response([
        'id' => 'places/ChIJ',
        'formattedAddress' => 'Paris, France',
        'addressComponents' => [
          [
            'longText' => 'France',
            'shortText' => 'FR',
            'types' => ['country', 'political'],
          ],
        ],
        'location' => [
          'latitude' => 48.8566,
          'longitude' => 2.3522,
        ],
      ], 200),
    ]);

    $response = app(GooglePlacesProxyService::class)->placeDetails('ChIJ', 'google-places-key');

    expect($response->json('status'))->toBe('OK')
      ->and($response->json('result.place_id'))->toBe('ChIJ')
      ->and($response->json('result.formatted_address'))->toBe('Paris, France')
      ->and($response->json('result.address_components.0.long_name'))->toBe('France')
      ->and($response->json('result.geometry.location.lat'))->toBe(48.8566);
  });

  it('removes API keys from response payloads', function () {
    $service = app(GooglePlacesProxyService::class);
    $apiKey = 'secret-google-key-value';

    $sanitized = $service->sanitizeResponseBody([
      'api_key' => $apiKey,
      'proxy_api_key' => 'proxy',
      'result' => [
        'url' => 'https://example.test?key='.$apiKey,
      ],
    ], $apiKey);

    expect($sanitized)->not->toHaveKey('api_key')
      ->and($sanitized)->not->toHaveKey('proxy_api_key')
      ->and($sanitized['result']['url'])->toBe('');
  });

  it('strips proxy key fields without scanning nested values when api key is empty', function () {
    $service = app(GooglePlacesProxyService::class);
    $nestedSecret = 'should-remain';

    $sanitized = $service->sanitizeResponseBody([
      'api_key' => 'removed',
      'proxy_api_key' => 'removed',
      'result' => ['url' => $nestedSecret],
    ], '');

    expect($sanitized)->not->toHaveKey('api_key')
      ->and($sanitized)->not->toHaveKey('proxy_api_key')
      ->and($sanitized['result']['url'])->toBe($nestedSecret);
  });
});
