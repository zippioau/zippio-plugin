<?php

namespace App\Jobs;

use App\Services\ZiaHandoffService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessZiaWebsiteQuoteServiceM8Job implements ShouldQueue
{
  use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

  public int $tries = 3;

  /**
   * @param  array{name: string, business: string, email: string, phone: string, website: string, recorded_at: string}  $details
   */
  public function __construct(
    public readonly array $details,
  ) {}

  public function handle(ZiaHandoffService $handoffService): void
  {
    try {
      $handoffService->writeWebsiteQuoteToServiceM8($this->details);
    } catch (\Throwable $exception) {
      Log::error('zia_website_quote_servicem8_failed', [
        'message' => $exception->getMessage(),
        'email' => $this->details['email'] ?? '',
      ]);

      $this->fail($exception);
    }
  }
}