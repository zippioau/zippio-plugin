<?php

use App\Models\ZiaChatLog;
use Illuminate\Support\Carbon;

describe('zia:purge-chat-logs command', function () {
  it('deletes logs older than 90 days and keeps newer logs', function () {
    Carbon::setTestNow(Carbon::parse('2026-01-15 12:00:00'));

    $old = ZiaChatLog::query()->create([
      'channel' => ZiaChatLog::CHANNEL_PLUGIN,
      'install_id' => 42,
      'cap_bucket' => 'plugin_setup',
      'knowledge_pack_id' => 1,
      'model_id' => 'claude-test',
      'transcript' => ['user_message' => 'old'],
    ]);
    $old->forceFill([
      'created_at' => Carbon::now()->subDays(91),
      'updated_at' => Carbon::now()->subDays(91),
    ])->save();

    $recent = ZiaChatLog::query()->create([
      'channel' => ZiaChatLog::CHANNEL_PLUGIN,
      'install_id' => 42,
      'cap_bucket' => 'plugin_setup',
      'knowledge_pack_id' => 1,
      'model_id' => 'claude-test',
      'transcript' => ['user_message' => 'recent'],
    ]);
    $recent->forceFill([
      'created_at' => Carbon::now()->subDays(10),
      'updated_at' => Carbon::now()->subDays(10),
    ])->save();

    $this->artisan('zia:purge-chat-logs')->assertSuccessful();

    expect(ZiaChatLog::query()->count())->toBe(1)
      ->and(ZiaChatLog::query()->first()?->transcript['user_message'] ?? null)->toBe('recent');

    Carbon::setTestNow();
  });
});