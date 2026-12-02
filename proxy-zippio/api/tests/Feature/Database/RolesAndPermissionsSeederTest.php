<?php

use Spatie\Permission\Models\Permission;

describe('RolesAndPermissionsSeeder', function () {
  beforeEach(function () {
    seedRolesAndPermissions();
  });

  it('creates servicem8_settings permissions for the api guard', function () {
    expect(Permission::query()->where('guard_name', 'api')->where('name', 'servicem8_settings.show')->exists())->toBeTrue()
      ->and(Permission::query()->where('guard_name', 'api')->where('name', 'servicem8_settings.update')->exists())->toBeTrue();
  });

  it('assigns servicem8_settings permissions to admin and superadmin roles', function () {
    $admin = createApiUser(['admin']);
    $superadmin = createApiUser(['superadmin']);

    expect($admin->hasPermissionTo('servicem8_settings.show'))->toBeTrue()
      ->and($admin->hasPermissionTo('servicem8_settings.update'))->toBeTrue()
      ->and($superadmin->hasPermissionTo('servicem8_settings.show'))->toBeTrue()
      ->and($superadmin->hasPermissionTo('servicem8_settings.update'))->toBeTrue();
  });

  it('does not assign servicem8_settings permissions to the operator role', function () {
    $operator = createApiUser(['operator']);

    expect($operator->hasPermissionTo('servicem8_settings.show'))->toBeFalse()
      ->and($operator->hasPermissionTo('servicem8_settings.update'))->toBeFalse();
  });

  it('creates smtp_settings permissions for the api guard', function () {
    expect(Permission::query()->where('guard_name', 'api')->where('name', 'smtp_settings.show')->exists())->toBeTrue()
      ->and(Permission::query()->where('guard_name', 'api')->where('name', 'smtp_settings.update')->exists())->toBeTrue();
  });

  it('assigns smtp_settings permissions to admin and superadmin roles', function () {
    $admin = createApiUser(['admin']);
    $superadmin = createApiUser(['superadmin']);

    expect($admin->hasPermissionTo('smtp_settings.show'))->toBeTrue()
      ->and($admin->hasPermissionTo('smtp_settings.update'))->toBeTrue()
      ->and($superadmin->hasPermissionTo('smtp_settings.show'))->toBeTrue()
      ->and($superadmin->hasPermissionTo('smtp_settings.update'))->toBeTrue();
  });

  it('does not assign smtp_settings permissions to the operator role', function () {
    $operator = createApiUser(['operator']);

    expect($operator->hasPermissionTo('smtp_settings.show'))->toBeFalse()
      ->and($operator->hasPermissionTo('smtp_settings.update'))->toBeFalse();
  });

  it('creates proxy_alert_settings permissions for the api guard', function () {
    expect(Permission::query()->where('guard_name', 'api')->where('name', 'proxy_alert_settings.show')->exists())->toBeTrue()
      ->and(Permission::query()->where('guard_name', 'api')->where('name', 'proxy_alert_settings.update')->exists())->toBeTrue();
  });

  it('assigns proxy_alert_settings permissions to admin and superadmin roles', function () {
    $admin = createApiUser(['admin']);
    $superadmin = createApiUser(['superadmin']);

    expect($admin->hasPermissionTo('proxy_alert_settings.show'))->toBeTrue()
      ->and($admin->hasPermissionTo('proxy_alert_settings.update'))->toBeTrue()
      ->and($superadmin->hasPermissionTo('proxy_alert_settings.show'))->toBeTrue()
      ->and($superadmin->hasPermissionTo('proxy_alert_settings.update'))->toBeTrue();
  });

  it('does not assign proxy_alert_settings permissions to the operator role', function () {
    $operator = createApiUser(['operator']);

    expect($operator->hasPermissionTo('proxy_alert_settings.show'))->toBeFalse()
      ->and($operator->hasPermissionTo('proxy_alert_settings.update'))->toBeFalse();
  });
});
