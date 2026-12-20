<?php

use App\Models\User;

describe('Auth login API', function () {
  beforeEach(function () {
    seedRolesAndPermissions();
    ensurePersonalAccessClientExists();
  });

  it('does not expose public registration', function () {
    $response = $this->postJson('/api/auth/register', [
      'firstname' => 'New',
      'lastname' => 'User',
      'email' => 'new@example.com',
      'password' => 'password123',
      'password_confirmation' => 'password123',
    ]);

    $response->assertNotFound();
    expect(User::query()->where('email', 'new@example.com')->exists())->toBeFalse();
  });

  it('logs in with email and returns a bearer token', function () {
    $user = createApiUser(['operator']);

    $response = $this->postJson('/api/auth/login', [
      'login' => $user->email,
      'password' => 'demo',
    ]);

    $response->assertOk()
      ->assertJsonPath('success', true)
      ->assertJsonPath('data.email', $user->email)
      ->assertJsonPath('data.id', $user->id);

    $token = $response->json('data.accessToken');
    expect($token)->toBeString()->not->toBeEmpty();

    $this->getJson('/api/auth/user', [
      'Authorization' => 'Bearer '.$token,
    ])
      ->assertOk()
      ->assertJsonPath('data.id', $user->id);
  });

  it('logs in with username and returns a bearer token', function () {
    $user = createApiUser(['admin']);

    $response = $this->postJson('/api/auth/login', [
      'login' => $user->username,
      'password' => 'demo',
    ]);

    $response->assertOk()
      ->assertJsonPath('success', true)
      ->assertJsonPath('data.username', $user->username);

    expect($response->json('data.accessToken'))->toBeString()->not->toBeEmpty();
  });

  it('allows login when email is not verified', function () {
    $user = User::factory()->unverified()->create();
    $user->syncRoles(['operator']);

    $response = $this->postJson('/api/auth/login', [
      'login' => $user->email,
      'password' => 'demo',
    ]);

    $response->assertOk()
      ->assertJsonPath('success', true)
      ->assertJsonPath('data.email_verified_at', null);
  });

  it('rejects invalid credentials', function () {
    $user = createApiUser(['operator']);

    $this->postJson('/api/auth/login', [
      'login' => $user->email,
      'password' => 'wrong-password',
    ])
      ->assertUnauthorized()
      ->assertJsonPath('success', false)
      ->assertJsonPath('message', 'Invalid credentials');

    $this->postJson('/api/auth/login', [
      'login' => 'nobody@example.com',
      'password' => 'demo',
    ])
      ->assertUnauthorized()
      ->assertJsonPath('message', 'Invalid credentials');
  });

  it('validates required login fields', function () {
    $this->postJson('/api/auth/login', [])
      ->assertUnprocessable()
      ->assertJsonValidationErrors(['login', 'password']);
  });
});