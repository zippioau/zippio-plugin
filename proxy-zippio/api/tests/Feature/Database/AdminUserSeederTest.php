<?php

use App\Models\User;
use Database\Seeders\AdminUserSeeder;

describe('AdminUserSeeder', function () {
  beforeEach(function () {
    seedRolesAndPermissions();
  });

  it('creates the default admin user without middlename', function () {
    $this->seed(AdminUserSeeder::class);

    $admin = User::query()->where('email', 'admin@example.com')->first();

    expect($admin)->not->toBeNull()
      ->and($admin->username)->toBe('admin')
      ->and($admin->firstname)->toBe('Admin')
      ->and($admin->lastname)->toBe('Admin')
      ->and($admin->hasRole('superadmin'))->toBeTrue();
  });

  it('does not create duplicate admin users when run again', function () {
    $this->seed(AdminUserSeeder::class);
    $this->seed(AdminUserSeeder::class);

    expect(User::query()->where('email', 'admin@example.com')->count())->toBe(1);
  });
});
