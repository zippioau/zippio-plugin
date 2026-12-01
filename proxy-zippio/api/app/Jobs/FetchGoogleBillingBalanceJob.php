<?php

namespace App\Jobs;

use App\Models\GoogleApiSetting;
use App\Services\GoogleBillingBalanceMonitorService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class FetchGoogleBillingBalanceJob implements ShouldQueue
{
  use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

  public function __construct(
    public int $googleApiSettingId,
  ) {}

  public function handle(GoogleBillingBalanceMonitorService $monitorService): int
  {
    GoogleApiSetting::query()->find($this->googleApiSettingId);

    return $monitorService->runCheck();
  }
}
