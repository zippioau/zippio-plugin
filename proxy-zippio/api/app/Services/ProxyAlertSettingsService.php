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
    if (isset($validated['recipients']) && is_array($validated['recipients'])) {
      $normalized = [];
      foreach ($validated['recipients'] as $email) {
        if (! is_string($email)) {
          continue;
        }

        $trimmed = trim($email);
        if ($trimmed !== '') {
          $normalized[] = $trimmed;
        }
      }

      $validated['recipients'] = array_values(array_unique($normalized));
    }

    $settings = $this->current();
    $settings->fill($validated);
    $settings->save();

    return $settings->fresh();
  }
}