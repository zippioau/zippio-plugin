<?php

use App\Models\ServiceM8Setting;
use App\Models\User;
use App\Policies\ServiceM8SettingPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;

uses(RefreshDatabase::class);

describe('ServiceM8SettingPolicy', function () {
  beforeEach(function () {
    seedRolesAndPermissions();
    $this->settings = ServiceM8Setting::current();
    $this->policy = app(ServiceM8SettingPolicy::class);
  });

  describe('viewAny', function () {
    it('allows users with servicem8_settings.show', function () {
      $user = User::factory()->create();
      $user->givePermissionTo('servicem8_settings.show');

      expect($this->policy->viewAny($user))->toBeTrue()
        ->and(Gate::forUser($user)->allows('viewAny', ServiceM8Setting::class))->toBeTrue();
    });

    it('denies users without servicem8_settings.show', function () {
      $user = createApiUser(['operator']);

      expect($this->policy->viewAny($user))->toBeFalse()
        ->and(Gate::forUser($user)->allows('viewAny', ServiceM8Setting::class))->toBeFalse();
    });
  });

  describe('view', function () {
    it('allows users with servicem8_settings.show', function () {
      $user = User::factory()->create();
      $user->givePermissionTo('servicem8_settings.show');

      expect($this->policy->view($user, $this->settings))->toBeTrue()
        ->and(Gate::forUser($user)->allows('view', $this->settings))->toBeTrue();
    });

    it('denies users without servicem8_settings.show', function () {
      $user = createApiUser(['operator']);

      expect($this->policy->view($user, $this->settings))->toBeFalse()
        ->and(Gate::forUser($user)->allows('view', $this->settings))->toBeFalse();
    });
  });

  describe('update', function () {
    it('allows users with servicem8_settings.update', function () {
      $user = createApiUser(['admin']);

      expect($this->policy->update($user, $this->settings))->toBeTrue()
        ->and(Gate::forUser($user)->allows('update', $this->settings))->toBeTrue();
    });

    it('denies users who only have servicem8_settings.show', function () {
      $user = User::factory()->create();
      $user->givePermissionTo('servicem8_settings.show');

      expect($this->policy->update($user, $this->settings))->toBeFalse()
        ->and(Gate::forUser($user)->allows('update', $this->settings))->toBeFalse();
    });

    it('denies users without servicem8_settings.update', function () {
      $user = createApiUser(['operator']);

      expect($this->policy->update($user, $this->settings))->toBeFalse()
        ->and(Gate::forUser($user)->allows('update', $this->settings))->toBeFalse();
    });
  });
});
