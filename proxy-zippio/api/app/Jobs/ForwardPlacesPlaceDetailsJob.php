<?php

namespace App\Jobs;

use App\Services\GooglePlacesProxyService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Client\Response;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ForwardPlacesPlaceDetailsJob implements ShouldQueue
{
  use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

  public function __construct(
    public string $placeId,
    public string $apiKey,
    public ?string $sessionToken = null,
  ) {}

  public function handle(GooglePlacesProxyService $placesProxyService): Response
  {
    return $placesProxyService->placeDetails($this->placeId, $this->apiKey, $this->sessionToken);
  }
}
