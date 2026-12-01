<?php

use App\Models\ServiceM8Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

describe('ServiceM8Setting model', function () {
  it('creates a singleton settings row via current()', function () {
    expect(ServiceM8Setting::query()->count())->toBe(0);

    $first = ServiceM8Setting::current();
    $second = ServiceM8Setting::current();

    expect($first->id)->toBe($second->id)
      ->and(ServiceM8Setting::query()->count())->toBe(1);
  });

  it('uses servicem8_settings migration schema and defaults on first create', function () {
    expect(Schema::hasTable('servicem8_settings'))->toBeTrue()
      ->and(Schema::hasColumn('servicem8_settings', 'app_id'))->toBeTrue()
      ->and(Schema::hasColumn('servicem8_settings', 'client_secret'))->toBeTrue()
      ->and(Schema::hasColumn('servicem8_settings', 'oauth_enabled'))->toBeTrue();

    $settings = ServiceM8Setting::current();

    expect($settings->app_id)->toBeNull()
      ->and($settings->client_secret)->toBeNull()
      ->and($settings->oauth_enabled)->toBeFalse();
  });

  it('casts oauth_enabled to a boolean', function () {
    $settings = ServiceM8Setting::current();
    $settings->oauth_enabled = 1;
    $settings->save();

    expect($settings->fresh()->oauth_enabled)->toBeTrue();
  });

  it('encrypts client_secret at rest and decrypts on read', function () {
    $settings = ServiceM8Setting::current();
    $settings->client_secret = 'servicem8-client-secret-value';
    $settings->save();

    $raw = DB::table('servicem8_settings')
      ->where('id', $settings->id)
      ->value('client_secret');

    expect($raw)->toBeString()
      ->and($raw)->not->toBe('servicem8-client-secret-value')
      ->and($settings->fresh()->client_secret)->toBe('servicem8-client-secret-value');
  });

  it('computes publicRedirectUri from app url, external prefix, and servicem8 callback path', function () {
    Config::set('app.url', 'https://crm.example.com/');
    Config::set('external.route_prefix', '/api/external/');
    Config::set('servicem8.oauth_callback_path', 'servicem8/oauth/callback');

    expect(ServiceM8Setting::current()->publicRedirectUri())
      ->toBe('https://crm.example.com/api/external/servicem8/oauth/callback');
  });

  it('trims slashes when building publicRedirectUri', function () {
    Config::set('app.url', 'https://crm.example.com///');
    Config::set('external.route_prefix', '///api/external///');
    Config::set('servicem8.oauth_callback_path', '///servicem8/oauth/callback///');

    expect(ServiceM8Setting::current()->publicRedirectUri())
      ->toBe('https://crm.example.com/api/external/servicem8/oauth/callback');
  });
});
