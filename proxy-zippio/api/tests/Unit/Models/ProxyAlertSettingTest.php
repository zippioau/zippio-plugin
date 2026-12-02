<?php

use App\Models\ProxyAlertSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

describe('ProxyAlertSetting', function () {
  it('stores recipients and throttle in the database', function () {
    expect(Schema::hasTable('proxy_alert_settings'))->toBeTrue()
      ->and(Schema::hasColumn('proxy_alert_settings', 'recipients'))->toBeTrue()
      ->and(Schema::hasColumn('proxy_alert_settings', 'throttle_minutes'))->toBeTrue();
  });

  it('creates a singleton row with defaults', function () {
    $settings = ProxyAlertSetting::current();

    expect($settings->recipients)->toBe([])
      ->and($settings->throttle_minutes)->toBe(60);
  });

  it('persists recipient emails', function () {
    $settings = ProxyAlertSetting::current();
    $settings->recipients = ['ops-one@example.com', 'ops-two@example.com'];
    $settings->save();

    expect($settings->fresh()->configuredRecipientEmails())->toBe([
      'ops-one@example.com',
      'ops-two@example.com',
    ]);
  });
});