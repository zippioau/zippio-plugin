<?php

namespace App\Services;

use App\Models\ServiceM8Setting;

class ServiceM8SettingsService
{
  public function current(): ServiceM8Setting
  {
    return ServiceM8Setting::current();
  }

  public function update(array $validated): ServiceM8Setting
  {
    if (array_key_exists('client_id', $validated)) {
      $validated['app_id'] = $validated['client_id'];
      unset($validated['client_id']);
    }

    foreach (['client_secret'] as $keyField) {
      if (
        array_key_exists($keyField, $validated)
        && ($validated[$keyField] === '' || $validated[$keyField] === null)
      ) {
        unset($validated[$keyField]);
      }
    }

    $settings = $this->current();
    $settings->fill($validated);
    $settings->save();

    return $settings->fresh();
  }
}
