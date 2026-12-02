<?php

use App\Models\ProxyAlertSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

describe('ProxyAlertSetting model', function () {
  it('creates a singleton settings row via current()', function () {
    $first = ProxyAlertSetting::current();
    $second = ProxyAlertSetting::current();

    expect($first->id)->toBe($second->id)
      ->and(ProxyAlertSetting::query()->count())->toBe(1);
  });

  it('uses proxy_alert_settings migration schema and defaults on first create', function () {
    expect(Schema::hasTable('proxy_alert_settings'))->toBeTrue()
      ->and(Schema::hasColumn('proxy_alert_settings', 'recipient_one'))->toBeTrue()
      ->and(Schema::hasColumn('proxy_alert_settings', 'recipient_two'))->toBeTrue()
      ->and(Schema::hasColumn('proxy_alert_settings', 'throttle_minutes'))->toBeTrue();

    $settings = ProxyAlertSetting::current();

    expect($settings->recipient_one)->toBeNull()
      ->and($settings->recipient_two)->toBeNull()
      ->and($settings->throttle_minutes)->toBe(60);
  });

  it('stores recipient emails as plain strings', function () {
    $settings = ProxyAlertSetting::current();
    $settings->recipient_one = 'ops-one@example.com';
    $settings->recipient_two = 'ops-two@example.com';
    $settings->save();

    expect($settings->fresh()->recipient_one)->toBe('ops-one@example.com')
      ->and($settings->fresh()->recipient_two)->toBe('ops-two@example.com');
  });
});