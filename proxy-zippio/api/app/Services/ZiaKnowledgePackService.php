<?php

namespace App\Services;

use App\Models\ZiaKnowledgePack;
use Illuminate\Support\Facades\DB;

class ZiaKnowledgePackService
{
  /**
   * @param  array{plugin_version?: ?string, body: string, is_fallback?: bool}  $data
   */
  public function create(array $data): ZiaKnowledgePack
  {
    return DB::transaction(function () use ($data) {
      $isFallback = (bool) ($data['is_fallback'] ?? false);

      if ($isFallback) {
        $this->clearFallbackFlag();
      }

      return ZiaKnowledgePack::query()->create([
        'plugin_version' => $isFallback ? null : ($data['plugin_version'] ?? null),
        'body' => $data['body'],
        'is_fallback' => $isFallback,
      ]);
    });
  }

  /**
   * @param  array{plugin_version?: ?string, body?: string, is_fallback?: bool}  $data
   */
  public function update(ZiaKnowledgePack $pack, array $data): ZiaKnowledgePack
  {
    return DB::transaction(function () use ($pack, $data) {
      $isFallback = array_key_exists('is_fallback', $data)
        ? (bool) $data['is_fallback']
        : $pack->is_fallback;

      if ($isFallback) {
        $this->clearFallbackFlag($pack->id);
      }

      $attributes = [];

      if (array_key_exists('body', $data)) {
        $attributes['body'] = $data['body'];
      }

      if (array_key_exists('is_fallback', $data)) {
        $attributes['is_fallback'] = $isFallback;
      }

      if ($isFallback) {
        $attributes['plugin_version'] = null;
      } elseif (array_key_exists('plugin_version', $data)) {
        $attributes['plugin_version'] = $data['plugin_version'];
      }

      $pack->fill($attributes);
      $pack->save();

      return $pack->fresh();
    });
  }

  private function clearFallbackFlag(?int $exceptId = null): void
  {
    $query = ZiaKnowledgePack::query()->where('is_fallback', true);

    if ($exceptId !== null) {
      $query->where('id', '!=', $exceptId);
    }

    $query->update(['is_fallback' => false]);
  }
}