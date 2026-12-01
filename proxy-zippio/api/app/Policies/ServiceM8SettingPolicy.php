<?php

namespace App\Policies;

use App\Models\ServiceM8Setting;
use App\Models\User;

class ServiceM8SettingPolicy
{
  public function viewAny(User $user): bool
  {
    return $user->hasPermissionTo('servicem8_settings.show');
  }

  public function view(User $user, ServiceM8Setting $model): bool
  {
    return $user->hasPermissionTo('servicem8_settings.show');
  }

  public function update(User $user, ServiceM8Setting $model): bool
  {
    return $user->hasPermissionTo('servicem8_settings.update');
  }
}
