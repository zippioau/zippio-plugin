<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ZiaChatLog extends Model
{
  public const CHANNEL_PLUGIN = 'plugin';

  public const CHANNEL_WEBSITE = 'website';

  protected $table = 'zia_chat_logs';

  protected $fillable = [
    'channel',
    'install_id',
    'visitor_id',
    'cap_bucket',
    'plugin_version',
    'knowledge_pack_id',
    'model_id',
    'transcript',
  ];

  protected function casts(): array
  {
    return [
      'install_id' => 'integer',
      'knowledge_pack_id' => 'integer',
      'transcript' => 'array',
    ];
  }

  public function knowledgePack(): BelongsTo
  {
    return $this->belongsTo(ZiaKnowledgePack::class, 'knowledge_pack_id');
  }
}