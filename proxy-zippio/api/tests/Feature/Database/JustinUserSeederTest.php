<?php

use App\Models\User;
use Database\Seeders\JustinUserSeeder;

describe('JustinUserSeeder', function () {
  beforeEach(function () {
    seedRolesAndPermissions();
  });

  it('creates the justin user with superadmin role', function () {
    $this->seed(JustinUserSeeder::class);

    $justin = User::query()->where('email', 'justin@example.com')->first();

    expect($justin)->not->toBeNull()
      ->and($justin->username)->toBe('justin')
      ->and($justin->firstname)->toBe('Justin')
      ->and($justin->lastname)->toBe('Justin')
      ->and($justin->hasRole('superadmin'))->toBeTrue();
  });

  it('does not create duplicate justin users when run again', function () {
    $this->seed(JustinUserSeeder::class);
    $this->seed(JustinUserSeeder::class);

    expect(User::query()->where('email', 'justin@example.com')->count())->toBe(1);
  });
});