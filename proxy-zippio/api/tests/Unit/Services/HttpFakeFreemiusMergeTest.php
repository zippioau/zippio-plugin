<?php

use Illuminate\Support\Facades\Http;

describe('Http fake merging for proxy tests', function () {
  it('keeps Freemius stubs when faking Google upstream URLs', function () {
    $googleUrl = (string) config('google_maps.places_autocomplete_url');
    fakeHttpWithFreemiusForProxy([
      $googleUrl => Http::response(['suggestions' => []], 200),
    ]);

    Http::post($googleUrl, ['input' => 'x']);
    Http::get('https://api.freemius.com/v1/products/9001/installs/12345.json');

    Http::assertSent(fn ($request) => str_contains($request->url(), 'places.googleapis.com'));
    Http::assertSent(fn ($request) => str_contains($request->url(), 'api.freemius.com'));
  });
});