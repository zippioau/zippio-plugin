<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserProvisioningService
{
  public function createFromAdminStore(array $validated): User
  {
    return DB::transaction(function () use ($validated) {
      $user = User::create([
        'firstname' => $validated['firstname'],
        'lastname' => $validated['lastname'],
        'username' => $validated['username'] ?? null,
        'email' => $validated['email'],
        'password' => Hash::make($validated['password']),
        'email_verified_at' => now(),
      ]);

      $user->assignRole($validated['role']);

      $user->load('roles');

      return $user;
    });
  }

  public function createFromRegistration(array $validated): User
  {
    return DB::transaction(function () use ($validated) {
      $user = User::create([
        'firstname' => $validated['firstname'],
        'lastname' => $validated['lastname'],
        'username' => $validated['username'] ?? null,
        'email' => $validated['email'],
        'password' => Hash::make($validated['password']),
        'verification_token' => Str::random(60),
        'verification_token_expires_at' => now()->addMinutes(
          (int) config('auth.verification.expire', 60)
        ),
      ]);

      return $user;
    });
  }
}
