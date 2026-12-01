<?php

use App\Models\GoogleApiSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

describe('GoogleApiSetting model', function () {
  beforeEach(function () {
    GoogleApiSetting::query()->delete();
  });

  it('creates a singleton settings row via current()', function () {
    expect(GoogleApiSetting::query()->count())->toBe(0);

    $first = GoogleApiSetting::current();
    $second = GoogleApiSetting::current();

    expect($first->id)->toBe($second->id)
      ->and(GoogleApiSetting::query()->count())->toBe(1);
  });

  it('uses consolidated migration schema and defaults on first create', function () {
    expect(Schema::hasTable('google_api_settings'))->toBeTrue()
      ->and(Schema::hasColumn('google_api_settings', 'places_enabled'))->toBeTrue()
      ->and(Schema::hasColumn('google_api_settings', 'google_api_key'))->toBeTrue()
      ->and(Schema::hasColumn('google_api_settings', 'min_balance_threshold'))->toBeTrue()
      ->and(Schema::hasColumn('google_api_settings', 'balance_notifications_enabled'))->toBeTrue()
      ->and(Schema::hasColumn('google_api_settings', 'proxy_api_key'))->toBeFalse()
      ->and(Schema::hasColumn('google_api_settings', 'routes_enabled'))->toBeFalse()
      ->and(Schema::hasColumn('google_api_settings', 'google_proxy_enabled'))->toBeFalse();

    $settings = GoogleApiSetting::current();

    expect($settings->places_enabled)->toBeTrue()
      ->and($settings->google_api_key)->toBeNull();
  });

  it('casts places_enabled to a boolean', function () {
    $settings = GoogleApiSetting::current();
    $settings->places_enabled = 0;
    $settings->save();

    expect($settings->fresh()->places_enabled)->toBeFalse();
  });
});
