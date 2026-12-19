<?php

namespace App\Console\Commands;

use App\Models\ZiaChatLog;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class PurgeZiaChatLogsCommand extends Command
{
  protected $signature = 'zia:purge-chat-logs {--days=90 : Delete logs older than this many days}';

  protected $description = 'Delete Zia chat logs older than the retention window';

  public function handle(): int
  {
    $days = max(1, (int) $this->option('days'));
    $cutoff = Carbon::now()->subDays($days);

    $deleted = ZiaChatLog::query()
      ->where('created_at', '<', $cutoff)
      ->delete();

    $this->info("Deleted {$deleted} Zia chat log(s) created before {$cutoff->toDateTimeString()}.");

    return self::SUCCESS;
  }
}