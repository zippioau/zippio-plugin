<?php

namespace App\Policies;

use App\Models\ProxyAlertSetting;
use App\Models\User;

class ProxyAlertSettingPolicy
{
  public function viewAny(User $user): bool
  {
    return $user->hasPermissionTo('proxy_alert_settings.show');
  }

  public function view(User $user, ProxyAlertSetting $model): bool
  {
    return $user->hasPermissionTo('proxy_alert_settings.show');
  }

  public function update(User $user, ProxyAlertSetting $model): bool
  {
    return $user->hasPermissionTo('proxy_alert_settings.update');
  }
}