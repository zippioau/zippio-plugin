<?php

use App\Models\SmtpSetting;
use Illuminate\Support\Facades\Config;

describe('SMTP settings admin API', function () {
  beforeEach(function () {
    seedRolesAndPermissions();
    configureSmtpSettings();
  });

  it('requires authentication to view settings', function () {
    $response = $this->getJson('/api/smtp-settings');

    $response->assertUnauthorized();
  });

  it('forbids users without show permission', function () {
    $user = createApiUser(['operator']);
    actingAsApiUser($user);

    $response = $this->getJson('/api/smtp-settings');

    $response->assertForbidden();
  });

  it('returns settings for users with show permission', function () {
    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $response = $this->getJson('/api/smtp-settings');

    $response->assertOk()
      ->assertJsonPath('success', true)
      ->assertJsonPath('data.host', 'smtp.example.com')
      ->assertJsonPath('data.port', 465)
      ->assertJsonPath('data.username', 'smtp-user')
      ->assertJsonPath('data.has_password', true)
      ->assertJsonPath('data.password', 'smtp-password-value')
      ->assertJsonPath('data.from_address', 'noreply@example.com')
      ->assertJsonPath('data.from_name', 'Zippio Proxy')
      ->assertJsonStructure([
        'data' => [
          'id',
          'host',
          'port',
          'username',
          'has_password',
          'password',
          'from_address',
          'from_name',
          'updated_at',
        ],
      ]);
  });

  it('requires authentication to update settings', function () {
    $response = $this->putJson('/api/smtp-settings', [
      'host' => 'other.example.com',
    ]);

    $response->assertUnauthorized();
  });

  it('forbids users without update permission', function () {
    $user = createApiUser(['operator']);
    actingAsApiUser($user);

    $response = $this->putJson('/api/smtp-settings', [
      'host' => 'other.example.com',
    ]);

    $response->assertForbidden();
  });

  it('updates settings for users with update permission', function () {
    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $response = $this->putJson('/api/smtp-settings', [
      'host' => 'mail.updated.example',
      'port' => 587,
      'from_name' => 'Updated App',
    ]);

    $response->assertOk()
      ->assertJsonPath('success', true)
      ->assertJsonPath('data.host', 'mail.updated.example')
      ->assertJsonPath('data.port', 587)
      ->assertJsonPath('data.from_name', 'Updated App');

    $settings = SmtpSetting::current();
    expect($settings->host)->toBe('mail.updated.example')
      ->and($settings->port)->toBe(587)
      ->and($settings->from_name)->toBe('Updated App');
  });

  it('validates from_address must be an email', function () {
    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $response = $this->putJson('/api/smtp-settings', [
      'from_address' => 'not-an-email',
    ]);

    $response->assertUnprocessable()
      ->assertJsonValidationErrors(['from_address']);
  });

  it('validates port must be within allowed range', function () {
    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $response = $this->putJson('/api/smtp-settings', [
      'port' => 70000,
    ]);

    $response->assertUnprocessable()
      ->assertJsonValidationErrors(['port']);
  });

  it('updates password when a new value is provided', function () {
    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $response = $this->putJson('/api/smtp-settings', [
      'password' => 'new-smtp-password',
    ]);

    $response->assertOk()
      ->assertJsonPath('data.has_password', true)
      ->assertJsonPath('data.password', 'new-smtp-password');

    expect(SmtpSetting::current()->password)->toBe('new-smtp-password');
  });

  it('does not clear stored password when empty strings are submitted', function () {
    $user = createApiUser(['superadmin']);
    actingAsApiUser($user);

    $settings = SmtpSetting::current();
    expect($settings->password)->not->toBeNull();

    $this->putJson('/api/smtp-settings', [
      'password' => '',
    ])->assertOk()
      ->assertJsonPath('data.has_password', true);

    $settings->refresh();
    expect($settings->password)->toBe('smtp-password-value');
  });

  it('applies updated settings to mail config', function () {
    Config::set('mail.default', 'array');

    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $this->putJson('/api/smtp-settings', [
      'host' => 'live.smtp.example',
      'from_address' => 'live@example.com',
    ])->assertOk();

    expect(config('mail.default'))->toBe('array')
      ->and(config('mail.mailers.smtp.host'))->toBe('live.smtp.example')
      ->and(config('mail.from.address'))->toBe('live@example.com');
  });
});
