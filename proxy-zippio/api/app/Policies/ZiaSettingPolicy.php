<?php

namespace App\Policies;

use App\Models\User;
use App\Models\ZiaSetting;

class ZiaSettingPolicy
{
  public function viewAny(User $user): bool
  {
    return $user->hasPermissionTo('zia_settings.show');
  }

  public function view(User $user, ZiaSetting $model): bool
  {
    return $user->hasPermissionTo('zia_settings.show');
  }

  public function update(User $user, ZiaSetting $model): bool
  {
    return $user->hasPermissionTo('zia_settings.update');
  }
}