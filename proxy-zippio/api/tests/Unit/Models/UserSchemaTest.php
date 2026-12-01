<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

describe('users table schema', function () {
  it('does not include middlename after migrations', function () {
    expect(Schema::hasTable('users'))->toBeTrue()
      ->and(Schema::hasColumn('users', 'middlename'))->toBeFalse()
      ->and(Schema::hasColumn('users', 'firstname'))->toBeTrue()
      ->and(Schema::hasColumn('users', 'lastname'))->toBeTrue();
  });
});
