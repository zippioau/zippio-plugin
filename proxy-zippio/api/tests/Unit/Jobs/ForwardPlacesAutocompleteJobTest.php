<?php

use App\Jobs\ForwardPlacesAutocompleteJob;
use App\Services\GooglePlacesProxyService;
use Illuminate\Support\Facades\Http;

describe('ForwardPlacesAutocompleteJob', function () {
  it('delegates autocomplete requests to the places proxy service', function () {
    Http::fake([
      config('google_maps.places_autocomplete_url') => Http::response(['suggestions' => []], 200),
    ]);

    $response = (new ForwardPlacesAutocompleteJob('Sydney', 'AU', 'places-key'))
      ->handle(app(GooglePlacesProxyService::class));

    expect($response->successful())->toBeTrue();
    Http::assertSent(fn ($request) => $request->data()['input'] === 'Sydney'
      && $request->data()['includedRegionCodes'] === ['AU']);
  });

  it('forwards sessionToken to the places proxy service', function () {
    Http::fake([
      config('google_maps.places_autocomplete_url') => Http::response(['suggestions' => []], 200),
    ]);

    (new ForwardPlacesAutocompleteJob('Sydney', null, 'places-key', 'session-abc'))
      ->handle(app(GooglePlacesProxyService::class));

    Http::assertSent(fn ($request) => ($request->data()['sessionToken'] ?? null) === 'session-abc');
  });
});
