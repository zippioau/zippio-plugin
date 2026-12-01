<?php

use App\Models\SmtpSetting;
use App\Models\User;
use App\Policies\SmtpSettingPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;

uses(RefreshDatabase::class);

describe('SmtpSettingPolicy', function () {
  beforeEach(function () {
    seedRolesAndPermissions();
    $this->settings = SmtpSetting::current();
    $this->policy = app(SmtpSettingPolicy::class);
  });

  describe('viewAny', function () {
    it('allows users with smtp_settings.show', function () {
      $user = User::factory()->create();
      $user->givePermissionTo('smtp_settings.show');

      expect($this->policy->viewAny($user))->toBeTrue()
        ->and(Gate::forUser($user)->allows('viewAny', SmtpSetting::class))->toBeTrue();
    });

    it('denies users without smtp_settings.show', function () {
      $user = createApiUser(['operator']);

      expect($this->policy->viewAny($user))->toBeFalse()
        ->and(Gate::forUser($user)->allows('viewAny', SmtpSetting::class))->toBeFalse();
    });
  });

  describe('update', function () {
    it('allows users with smtp_settings.update', function () {
      $user = createApiUser(['admin']);

      expect($this->policy->update($user, $this->settings))->toBeTrue()
        ->and(Gate::forUser($user)->allows('update', $this->settings))->toBeTrue();
    });

    it('denies users who only have smtp_settings.show', function () {
      $user = User::factory()->create();
      $user->givePermissionTo('smtp_settings.show');

      expect($this->policy->update($user, $this->settings))->toBeFalse()
        ->and(Gate::forUser($user)->allows('update', $this->settings))->toBeFalse();
    });
  });
});
