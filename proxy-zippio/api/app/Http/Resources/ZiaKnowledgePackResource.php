<?php

namespace App\Http\Resources;

use App\Models\ZiaKnowledgePack;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ZiaKnowledgePackResource extends JsonResource
{
  public function toArray(Request $request): array
  {
    /** @var ZiaKnowledgePack $pack */
    $pack = $this->resource;

    return [
      'id' => $pack->id,
      'plugin_version' => $pack->plugin_version,
      'body' => $pack->body,
      'is_fallback' => $pack->is_fallback,
      'updated_at' => $pack->updated_at?->toIso8601String(),
    ];
  }
}