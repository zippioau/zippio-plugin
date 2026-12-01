<?php

use App\Jobs\ForwardPlacesPlaceDetailsJob;
use App\Services\GooglePlacesProxyService;
use Illuminate\Support\Facades\Http;

describe('ForwardPlacesPlaceDetailsJob', function () {
  it('delegates place details requests to the places proxy service', function () {
    Http::fake([
      config('google_maps.places_details_url').'/ChIJ' => Http::response([
        'id' => 'places/ChIJ',
        'formattedAddress' => 'Paris, France',
      ], 200),
    ]);

    $response = (new ForwardPlacesPlaceDetailsJob('ChIJ', 'places-key'))
      ->handle(app(GooglePlacesProxyService::class));

    expect($response->successful())->toBeTrue()
      ->and($response->json('result.formatted_address'))->toBe('Paris, France');

    Http::assertSent(fn ($request) => $request->url() === config('google_maps.places_details_url').'/ChIJ'
      && $request->header('X-Goog-Api-Key')[0] === 'places-key');
  });

  it('forwards sessionToken to the places proxy service', function () {
    Http::fake([
      config('google_maps.places_details_url').'/ChIJ' => Http::response(['id' => 'places/ChIJ'], 200),
    ]);

    (new ForwardPlacesPlaceDetailsJob('ChIJ', 'places-key', 'session-abc'))
      ->handle(app(GooglePlacesProxyService::class));

    Http::assertSent(fn ($request) => ($request->data()['sessionToken'] ?? null) === 'session-abc');
  });
});
