<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceM8OAuthTokenResource extends JsonResource
{
  /**
   * @param  array<string, mixed>  $resource
   */
  public function __construct($resource)
  {
    parent::__construct($resource);
  }

  /**
   * @return array<string, mixed>
   */
  public function toArray(Request $request): array
  {
    /** @var array<string, mixed> $tokens */
    $tokens = is_array($this->resource) ? $this->resource : [];

    $payload = [
      'access_token' => $tokens['access_token'] ?? null,
      'token_type' => $tokens['token_type'] ?? 'Bearer',
    ];

    if (array_key_exists('expires_in', $tokens)) {
      $payload['expires_in'] = $tokens['expires_in'];
    }

    if (isset($tokens['refresh_token']) && is_string($tokens['refresh_token']) && $tokens['refresh_token'] !== '') {
      $payload['refresh_token'] = $tokens['refresh_token'];
    }

    return $payload;
  }
}
