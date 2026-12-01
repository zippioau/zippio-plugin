<?php

namespace App\Policies;

use App\Models\SmtpSetting;
use App\Models\User;

class SmtpSettingPolicy
{
  public function viewAny(User $user): bool
  {
    return $user->hasPermissionTo('smtp_settings.show');
  }

  public function view(User $user, SmtpSetting $model): bool
  {
    return $user->hasPermissionTo('smtp_settings.show');
  }

  public function update(User $user, SmtpSetting $model): bool
  {
    return $user->hasPermissionTo('smtp_settings.update');
  }
}
