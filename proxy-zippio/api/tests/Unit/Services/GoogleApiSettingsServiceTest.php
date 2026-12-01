<?php

use App\Services\GoogleApiSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('GoogleApiSettingsService', function () {
  it('ignores empty key fields on update', function () {
    configureGoogleApiSettings([
      'google_api_key' => 'keep-google-key',
    ]);

    $service = app(GoogleApiSettingsService::class);
    $updated = $service->update([
      'google_api_key' => '',
      'places_enabled' => false,
    ]);

    expect((string) $updated->google_api_key)->toBe('keep-google-key')
      ->and($updated->places_enabled)->toBeFalse();
  });

  it('persists places_enabled on update', function () {
    configureGoogleApiSettings(['places_enabled' => true]);

    $service = app(GoogleApiSettingsService::class);
    $updated = $service->update(['places_enabled' => false]);

    expect($updated->places_enabled)->toBeFalse();

    $updated = $service->update(['places_enabled' => true]);

    expect($updated->places_enabled)->toBeTrue();
  });
});
