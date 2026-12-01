<?php

use App\Http\Resources\UserResource;

describe('User API responses', function () {
  beforeEach(function () {
    seedRolesAndPermissions();
  });

  it('does not expose middlename in UserResource output', function () {
    $user = createApiUser(['admin']);

    $payload = (new UserResource($user))->resolve(request());

    expect($payload)->not->toHaveKey('middlename')
      ->and($payload)->toHaveKeys(['id', 'firstname', 'lastname', 'email']);
  });
});
