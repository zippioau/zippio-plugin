<?php

namespace App\Jobs;

use App\Services\ServiceM8TokenExchangeService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ExchangeServiceM8OAuthTokenJob implements ShouldQueue
{
  use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

  public function __construct(
    public readonly string $grantType,
    public readonly string $token,
  ) {}

  /**
   * @return array<string, mixed>|null
   */
  public function handle(ServiceM8TokenExchangeService $tokenExchangeService): ?array
  {
    return match ($this->grantType) {
      'authorization_code' => $tokenExchangeService->exchangeAuthorizationCode($this->token),
      'refresh_token' => $tokenExchangeService->exchangeRefreshToken($this->token),
      default => null,
    };
  }
}
