<?php

use App\Support\DevelopmentEnv;

describe('DevelopmentEnv', function () {
  afterEach(function () {
    setDevelopmentEnvForTest([
      'DEV_ENV_TEST_LIST' => null,
      'DEV_ENV_TEST_STRING' => null,
      'DEV_ENV_TEST_BOOL' => null,
    ]);
  });

  it('parses comma-separated email lists', function () {
    setDevelopmentEnvForTest(['DEV_ENV_TEST_LIST' => 'one@example.com, two@example.com']);

    expect(DevelopmentEnv::optionalList('DEV_ENV_TEST_LIST'))
      ->toBe(['one@example.com', 'two@example.com']);
  });

  it('treats empty strings as absent', function () {
    setDevelopmentEnvForTest(['DEV_ENV_TEST_STRING' => '']);

    expect(DevelopmentEnv::optionalString('DEV_ENV_TEST_STRING'))->toBeNull();
  });

  it('parses boolean env values', function () {
    setDevelopmentEnvForTest(['DEV_ENV_TEST_BOOL' => 'true']);
    expect(DevelopmentEnv::optionalBoolean('DEV_ENV_TEST_BOOL'))->toBeTrue();

    setDevelopmentEnvForTest(['DEV_ENV_TEST_BOOL' => 'false']);
    expect(DevelopmentEnv::optionalBoolean('DEV_ENV_TEST_BOOL'))->toBeFalse();
  });
});