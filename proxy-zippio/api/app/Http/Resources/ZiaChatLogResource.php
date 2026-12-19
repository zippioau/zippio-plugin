<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\ZiaChatLog
 */
class ZiaChatLogResource extends JsonResource
{
  /**
   * @return array<string, mixed>
   */
  public function toArray(Request $request): array
  {
    return [
      'id' => $this->id,
      'channel' => $this->channel,
      'install_id' => $this->install_id,
      'visitor_id' => $this->visitor_id,
      'cap_bucket' => $this->cap_bucket,
      'plugin_version' => $this->plugin_version,
      'model_id' => $this->model_id,
      'knowledge_pack_id' => $this->knowledge_pack_id,
      'transcript' => $this->transcript,
      'created_at' => $this->created_at?->toIso8601String(),
    ];
  }
}