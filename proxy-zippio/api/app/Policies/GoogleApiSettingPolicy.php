<?php

namespace App\Policies;

use App\Models\GoogleApiSetting;
use App\Models\User;

class GoogleApiSettingPolicy
{
  public function viewAny(User $user): bool
  {
    return $user->hasPermissionTo('google_api_settings.show');
  }

  public function view(User $user, GoogleApiSetting $model): bool
  {
    return $user->hasPermissionTo('google_api_settings.show');
  }

  public function update(User $user, GoogleApiSetting $model): bool
  {
    return $user->hasPermissionTo('google_api_settings.update');
  }
}
