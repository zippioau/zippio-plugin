<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class JustinUserSeeder extends Seeder
{
  public function run(): void
  {
    $user = User::firstOrCreate(
      [
        'username' => 'justin',
        'email' => 'justin@example.com',
      ],
      [
        'lastname' => 'Justin',
        'firstname' => 'Justin',
        'email_verified_at' => now(),
        'password' => Hash::make('secret'),
      ]
    );

    if (!$user->hasRole('superadmin')) {
      $user->assignRole('superadmin');
    }
  }
}