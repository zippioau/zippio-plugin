<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GoogleApiDashboardBalanceResource extends JsonResource
{
  /**
   * @param  array<string, mixed>  $resource
   */
  public function __construct(array $resource)
  {
    parent::__construct($resource);
  }

  /**
   * @return array<string, mixed>
   */
  public function toArray(Request $request): array
  {
    return [
      'has_billing_credentials' => (bool) ($this->resource['has_billing_credentials'] ?? false),
      'balance_usd' => $this->resource['balance_usd'] ?? null,
      'billing_account_name' => $this->resource['billing_account_name'] ?? null,
      'checked_at' => $this->resource['checked_at'] ?? null,
      'min_balance_threshold' => $this->resource['min_balance_threshold'] ?? null,
      'status' => $this->resource['status'] ?? null,
    ];
  }
}
