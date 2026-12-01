<?php

namespace App\Services;

use App\Models\SmtpSetting;

class SmtpSettingsService
{
  public function __construct(
    private readonly SmtpMailConfigService $mailConfigService,
  ) {}

  public function current(): SmtpSetting
  {
    return SmtpSetting::current();
  }

  public function update(array $validated): SmtpSetting
  {
    foreach (['password'] as $keyField) {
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

    $this->mailConfigService->applyFromDatabase();

    return $settings->fresh();
  }
}
