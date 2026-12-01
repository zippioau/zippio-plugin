<?php

use App\Models\SmtpSetting;
use App\Policies\SmtpSettingPolicy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

describe('SmtpSetting model', function () {
  it('creates a singleton settings row via current()', function () {
    $first = SmtpSetting::current();
    $second = SmtpSetting::current();

    expect($first->id)->toBe($second->id)
      ->and(SmtpSetting::query()->count())->toBe(1);
  });

  it('uses smtp_settings migration schema and defaults on first create', function () {
    expect(Schema::hasTable('smtp_settings'))->toBeTrue()
      ->and(Schema::hasColumn('smtp_settings', 'host'))->toBeTrue()
      ->and(Schema::hasColumn('smtp_settings', 'password'))->toBeTrue();

    $settings = SmtpSetting::current();

    expect($settings->host)->toBeNull()
      ->and($settings->password)->toBeNull();
  });

  it('encrypts password at rest and decrypts on read', function () {
    $settings = SmtpSetting::current();
    $settings->password = 'secret-smtp-password';
    $settings->save();

    $raw = DB::table('smtp_settings')
      ->where('id', $settings->id)
      ->value('password');

    expect($raw)->toBeString()
      ->and($raw)->not->toBe('secret-smtp-password')
      ->and($settings->fresh()->password)->toBe('secret-smtp-password');
  });

  it('detects configured settings when host is set', function () {
    $settings = SmtpSetting::current();
    $settings->host = 'smtp.example.com';
    $settings->save();

    expect($settings->fresh()->isConfigured())->toBeTrue();
  });

  it('detects configured settings when from address is set', function () {
    $settings = SmtpSetting::current();
    $settings->from_address = 'noreply@example.com';
    $settings->save();

    expect($settings->fresh()->isConfigured())->toBeTrue();
  });

  it('treats empty row as not configured', function () {
    expect(SmtpSetting::current()->isConfigured())->toBeFalse();
  });
});

describe('SmtpMailConfigService', function () {
  it('does not override mail config when settings are not configured', function () {
    Config::set('mail.default', 'array');

    app(\App\Services\SmtpMailConfigService::class)->applyFromDatabase();

    expect(config('mail.default'))->toBe('array');
  });

  it('applies database settings when configured', function () {
    configureSmtpSettings();

    app(\App\Services\SmtpMailConfigService::class)->applyFromDatabase();

    expect(config('mail.mailers.smtp.host'))->toBe('smtp.example.com')
      ->and(config('mail.mailers.smtp.port'))->toBe(465)
      ->and(config('mail.mailers.smtp.username'))->toBe('smtp-user')
      ->and(config('mail.mailers.smtp.password'))->toBe('smtp-password-value')
      ->and(config('mail.from.address'))->toBe('noreply@example.com')
      ->and(config('mail.from.name'))->toBe('Zippio Proxy');
  });
});

describe('SmtpSettingsService', function () {
  it('omits empty password on update', function () {
    configureSmtpSettings();

    $service = app(\App\Services\SmtpSettingsService::class);
    $service->update(['password' => '']);

    expect(SmtpSetting::current()->password)->toBe('smtp-password-value');
  });

  it('stores a new password when provided', function () {
    configureSmtpSettings();

    $service = app(\App\Services\SmtpSettingsService::class);
    $service->update(['password' => 'rotated-smtp-password']);

    expect(SmtpSetting::current()->password)->toBe('rotated-smtp-password');
  });

  it('applies updated settings to mail config after update', function () {
    Config::set('mail.default', 'array');

    configureSmtpSettings();

    $service = app(\App\Services\SmtpSettingsService::class);
    $service->update(['host' => 'relay.example.com', 'from_name' => 'Updated Sender']);

    expect(config('mail.default'))->toBe('array')
      ->and(config('mail.mailers.smtp.host'))->toBe('relay.example.com')
      ->and(config('mail.from.name'))->toBe('Updated Sender');
  });
});
