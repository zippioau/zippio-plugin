<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ZiaKnowledgePack extends Model
{
  protected $table = 'zia_knowledge_packs';

  protected $fillable = [
    'plugin_version',
    'body',
    'is_fallback',
  ];

  protected function casts(): array
  {
    return [
      'is_fallback' => 'boolean',
    ];
  }
}