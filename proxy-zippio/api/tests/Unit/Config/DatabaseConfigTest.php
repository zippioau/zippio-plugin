<?php

describe('database config', function () {
  it('defines mariadb and mariadb_test connections with the mariadb driver', function () {
    expect(config('database.connections.mariadb.driver'))->toBe('mariadb')
      ->and(config('database.connections.mariadb_test.driver'))->toBe('mariadb');
  });

  it('does not define a legacy mysql connection', function () {
    expect(config('database.connections'))->not->toHaveKey('mysql');
  });

  it('uses mariadb_test as the default connection in the test suite', function () {
    expect(config('database.default'))->toBe('mariadb_test')
      ->and(config('database.connections.'.config('database.default').'.driver'))->toBe('mariadb');
  });

  it('wires mariadb_test to DB_TEST environment variables', function () {
    $connection = config('database.connections.mariadb_test');

    expect($connection['host'])->toBe(env('DB_TEST_HOST', '127.0.0.1'))
      ->and($connection['port'])->toBe(env('DB_TEST_PORT', '3306'))
      ->and($connection['database'])->toBe(env('DB_TEST_DATABASE', 'app_test'))
      ->and($connection['username'])->toBe(env('DB_TEST_USERNAME', 'root'))
      ->and($connection['password'])->toBe(env('DB_TEST_PASSWORD', ''));
  });

  it('wires mariadb to primary DB environment variables', function () {
    $connection = config('database.connections.mariadb');

    expect($connection['host'])->toBe(env('DB_HOST', '127.0.0.1'))
      ->and($connection['port'])->toBe(env('DB_PORT', '3306'))
      ->and($connection['database'])->toBe(env('DB_DATABASE', 'laravel'))
      ->and($connection['username'])->toBe(env('DB_USERNAME', 'root'))
      ->and($connection['password'])->toBe(env('DB_PASSWORD', ''));
  });
});
