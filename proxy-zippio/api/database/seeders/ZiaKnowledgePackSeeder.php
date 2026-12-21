<?php

namespace Database\Seeders;

use App\Models\ZiaKnowledgePack;
use Illuminate\Database\Seeder;
use RuntimeException;

class ZiaKnowledgePackSeeder extends Seeder
{
  public function run(): void
  {
    $version = (string) config('zia.seed_plugin_version', '1.0.8');
    $packsPath = resource_path('zia/packs');

    $fallbackPath = $packsPath.'/fallback.md';
    $versionPath = $packsPath.'/'.$version.'.md';

    if (! is_readable($fallbackPath) || ! is_readable($versionPath)) {
      throw new RuntimeException('Zia knowledge pack source files are missing.');
    }

    $fallbackBody = trim((string) file_get_contents($fallbackPath));
    $versionBody = trim((string) file_get_contents($versionPath));

    ZiaKnowledgePack::query()->where('is_fallback', true)->update(['is_fallback' => false]);

    ZiaKnowledgePack::query()->updateOrCreate(
      ['plugin_version' => null],
      ['body' => $fallbackBody, 'is_fallback' => true],
    );

    ZiaKnowledgePack::query()->updateOrCreate(
      ['plugin_version' => $version],
      ['body' => $versionBody, 'is_fallback' => false],
    );
  }
}