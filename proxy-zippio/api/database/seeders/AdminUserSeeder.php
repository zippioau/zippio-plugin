<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
  public function run(): void
  {
    $user = User::firstOrCreate(
      [
        'username' => 'admin',
        'email' => 'admin@example.com',
      ],
      [
        'lastname' => 'Admin',
        'firstname' => 'Admin',
        'email_verified_at' => now(),
        'password' => Hash::make('secret'),
      ]
    );

    if (!$user->hasRole('superadmin')) {
      $user->assignRole('superadmin');
    }
  }
}
