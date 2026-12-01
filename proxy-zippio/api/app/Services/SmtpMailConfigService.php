<?php

namespace App\Services;

use App\Models\SmtpSetting;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;

class SmtpMailConfigService
{
  public function applyFromDatabase(): void
  {
    try {
      if (! Schema::hasTable('smtp_settings')) {
        return;
      }
    } catch (\Throwable) {
      return;
    }

    $settings = SmtpSetting::current();

    if (! $settings->isConfigured()) {
      return;
    }

    $existingSmtp = config('mail.mailers.smtp', []);

    Config::set('mail.mailers.smtp', array_merge($existingSmtp, [
      'transport' => 'smtp',
      'host' => $settings->host ?: ($existingSmtp['host'] ?? '127.0.0.1'),
      'port' => $settings->port ?? ($existingSmtp['port'] ?? 2525),
      'username' => $settings->username,
      'password' => $settings->password,
    ]));

    Config::set('mail.from', [
      'address' => $settings->from_address ?? config('mail.from.address'),
      'name' => $settings->from_name ?? config('mail.from.name'),
    ]);
  }
}
