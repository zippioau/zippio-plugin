<?php

namespace App\Console\Commands;

use App\Jobs\RefreshZiaServiceM8ConnectionJob;
use Illuminate\Console\Command;

class RefreshZiaServiceM8ConnectionCommand extends Command
{
  protected $signature = 'zia:refresh-servicem8-connection';

  protected $description = 'Refresh the Zia operator ServiceM8 OAuth tokens when the access token is near expiry';

  public function handle(): int
  {
    RefreshZiaServiceM8ConnectionJob::dispatchSync();

    $this->info('Zia ServiceM8 connection refresh check complete.');

    return self::SUCCESS;
  }
}