<?php

namespace App\Jobs;

use App\Services\ZiaServiceM8OAuthService;
use Illuminate\Bus\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Proactively refresh the operator ServiceM8 OAuth connection (sync; run via scheduler).
 */
class RefreshZiaServiceM8ConnectionJob
{
  use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

  public function handle(ZiaServiceM8OAuthService $oauthService): void
  {
    $oauthService->refreshConnectionIfNeeded();
  }
}