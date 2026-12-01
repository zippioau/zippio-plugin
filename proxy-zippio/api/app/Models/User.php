<?php

namespace App\Models;

use App\Notifications\RegistrationNotification;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\RegistrationLoginLinkNotification;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements OAuthenticatable
{
  use HasApiTokens, HasFactory, HasRoles, Notifiable, SoftDeletes;

  protected $fillable = [
    'username',
    'email',
    'password',
    'firstname',
    'lastname',
    'verification_token',
    'verification_token_expires_at',
  ];

  protected $hidden = [
    'password',
    'remember_token',
    'verification_token',
  ];

  protected function casts(): array
  {
    return [
      'email_verified_at' => 'datetime',
      'verification_token_expires_at' => 'datetime',
      'password' => 'hashed',
    ];
  }

  public function sendRegistrationNotification(): void
  {
    $this->notify(new RegistrationNotification());
  }

  public function sendRegistrationLoginLinkNotification(): void
  {
    $this->notify(new RegistrationLoginLinkNotification());
  }

  public function sendPasswordResetNotification($token): void
  {
    $this->notify(new ResetPasswordNotification($token));
  }
}
