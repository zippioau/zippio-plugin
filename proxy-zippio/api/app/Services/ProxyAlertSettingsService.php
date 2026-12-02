<?php

namespace App\Services;

use App\Models\ProxyAlertSetting;

class ProxyAlertSettingsService
{
  public function current(): ProxyAlertSetting
  {
    return ProxyAlertSetting::current();
  }

  public function update(array $validated): ProxyAlertSetting
  {
    $settings = $this->current();
    $settings->fill($validated);
    $settings->save();

    return $settings->fresh();
  }
}