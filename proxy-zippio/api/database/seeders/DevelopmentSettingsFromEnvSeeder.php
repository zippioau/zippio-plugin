<?php

namespace Database\Seeders;

use App\Services\DevelopmentSettingsFromEnvService;
use Illuminate\Database\Seeder;

class DevelopmentSettingsFromEnvSeeder extends Seeder
{
  public function run(): void
  {
    $service = app(DevelopmentSettingsFromEnvService::class);

    if (! $service->shouldRun()) {
      return;
    }

    $service->apply();
  }
}