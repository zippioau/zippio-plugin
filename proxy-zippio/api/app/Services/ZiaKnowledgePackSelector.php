<?php

namespace App\Services;

use App\Models\ZiaKnowledgePack;

class ZiaKnowledgePackSelector
{
  public function packForVersion(string $reported): ZiaKnowledgePack
  {
    $exact = ZiaKnowledgePack::query()
      ->where('plugin_version', $reported)
      ->where('is_fallback', false)
      ->first();

    if ($exact !== null) {
      return $exact;
    }

    $best = null;

    foreach ($this->versionedPacks() as $pack) {
      if (version_compare($pack->plugin_version, $reported, '>')) {
        continue;
      }

      if ($best === null || version_compare($pack->plugin_version, $best->plugin_version, '>') > 0) {
        $best = $pack;
      }
    }

    if ($best !== null) {
      return $best;
    }

    return $this->fallbackPack();
  }

  public function packForWebsite(): ZiaKnowledgePack
  {
    return $this->fallbackPack();
  }

  private function fallbackPack(): ZiaKnowledgePack
  {
    return ZiaKnowledgePack::query()->where('is_fallback', true)->firstOrFail();
  }

  /**
   * @return \Illuminate\Support\Collection<int, ZiaKnowledgePack>
   */
  private function versionedPacks()
  {
    return ZiaKnowledgePack::query()
      ->where('is_fallback', false)
      ->whereNotNull('plugin_version')
      ->get();
  }
}