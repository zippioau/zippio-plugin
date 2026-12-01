<?php

namespace App\Console\Commands;

use App\Jobs\FetchGoogleBillingBalanceJob;
use App\Models\GoogleApiSetting;
use Illuminate\Console\Command;

class GoogleBillingCheckBalanceCommand extends Command
{
  protected $signature = 'google:billing-check-balance';

  protected $description = 'Check Google Cloud billing balance and send low-balance email alerts when configured';

  public function handle(): int
  {
    $settings = GoogleApiSetting::current();

    FetchGoogleBillingBalanceJob::dispatchSync($settings->id);

    return self::SUCCESS;
  }
}
