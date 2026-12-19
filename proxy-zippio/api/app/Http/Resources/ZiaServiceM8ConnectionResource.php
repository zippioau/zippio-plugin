<?php

namespace App\Http\Resources;

use App\Models\ZiaServiceM8Connection;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ZiaServiceM8ConnectionResource extends JsonResource
{
  public function toArray(Request $request): array
  {
    /** @var ZiaServiceM8Connection $connection */
    $connection = $this->resource;

    return [
      'connected' => $connection->isConnected(),
      'expires_at' => $connection->expires_at?->toIso8601String(),
      'updated_at' => $connection->updated_at?->toIso8601String(),
    ];
  }
}