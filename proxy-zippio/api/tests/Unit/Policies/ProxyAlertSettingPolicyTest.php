<?php

use App\Models\ProxyAlertSetting;
use App\Models\User;
use App\Policies\ProxyAlertSettingPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;

uses(RefreshDatabase::class);

describe('ProxyAlertSettingPolicy', function () {
  beforeEach(function () {
    seedRolesAndPermissions();
    $this->settings = ProxyAlertSetting::current();
    $this->policy = app(ProxyAlertSettingPolicy::class);
  });

  describe('viewAny', function () {
    it('allows users with proxy_alert_settings.show', function () {
      $user = User::factory()->create();
      $user->givePermissionTo('proxy_alert_settings.show');

      expect($this->policy->viewAny($user))->toBeTrue()
        ->and(Gate::forUser($user)->allows('viewAny', ProxyAlertSetting::class))->toBeTrue();
    });

    it('denies users without proxy_alert_settings.show', function () {
      $user = createApiUser(['operator']);

      expect($this->policy->viewAny($user))->toBeFalse()
        ->and(Gate::forUser($user)->allows('viewAny', ProxyAlertSetting::class))->toBeFalse();
    });
  });

  describe('update', function () {
    it('allows users with proxy_alert_settings.update', function () {
      $user = createApiUser(['admin']);

      expect($this->policy->update($user, $this->settings))->toBeTrue()
        ->and(Gate::forUser($user)->allows('update', $this->settings))->toBeTrue();
    });

    it('denies users who only have proxy_alert_settings.show', function () {
      $user = User::factory()->create();
      $user->givePermissionTo('proxy_alert_settings.show');

      expect($this->policy->update($user, $this->settings))->toBeFalse()
        ->and(Gate::forUser($user)->allows('update', $this->settings))->toBeFalse();
    });
  });
});