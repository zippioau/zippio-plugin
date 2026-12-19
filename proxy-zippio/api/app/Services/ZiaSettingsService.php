<?php

namespace App\Services;

use App\Models\ZiaSetting;

class ZiaSettingsService
{
  public function current(): ZiaSetting
  {
    return ZiaSetting::current();
  }

  public function update(array $validated): ZiaSetting
  {
    foreach (['claude_api_key'] as $keyField) {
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