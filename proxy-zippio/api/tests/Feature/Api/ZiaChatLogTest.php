<?php

use App\Models\ZiaChatLog;

describe('Zia chat log admin API', function () {
  beforeEach(function () {
    seedRolesAndPermissions();
  });

  it('requires authentication', function () {
    $this->getJson('/api/zia-chat-logs')->assertUnauthorized();
  });

  it('forbids users without zia_settings.show', function () {
    actingAsApiUser(createApiUser(['operator']));

    $this->getJson('/api/zia-chat-logs')->assertForbidden();
  });

  it('lists recent redacted chat logs for admins', function () {
    actingAsApiUser(createApiUser(['admin']));

    ZiaChatLog::query()->create([
      'channel' => ZiaChatLog::CHANNEL_WEBSITE,
      'visitor_id' => '550e8400-e29b-41d4-a716-446655440000',
      'cap_bucket' => 'website_visitor',
      'knowledge_pack_id' => 1,
      'model_id' => 'claude-test',
      'transcript' => [
        'user_message' => 'password=[REDACTED]',
        'assistant_reply' => 'All good',
        'screenshot_attached' => true,
      ],
    ]);

    $response = $this->getJson('/api/zia-chat-logs');

    $response->assertOk()
      ->assertJsonPath('success', true)
      ->assertJsonPath('data.0.channel', ZiaChatLog::CHANNEL_WEBSITE)
      ->assertJsonPath('data.0.transcript.screenshot_attached', true)
      ->assertJsonPath('pagination.current_page', 1)
      ->assertJsonPath('pagination.per_page', 10)
      ->assertJsonPath('pagination.total', 1);

    $encoded = json_encode($response->json('data'));
    expect($encoded)->not->toContain('sk_live')
      ->and($encoded)->not->toContain('iVBOR');
  });

  it('paginates chat logs', function () {
    actingAsApiUser(createApiUser(['admin']));

    foreach (range(1, 12) as $index) {
      ZiaChatLog::query()->create([
        'channel' => ZiaChatLog::CHANNEL_PLUGIN,
        'cap_bucket' => 'plugin_setup',
        'knowledge_pack_id' => 1,
        'model_id' => 'claude-test',
        'transcript' => ['user_message' => "message-{$index}"],
        'created_at' => now()->subMinutes($index),
      ]);
    }

    $pageOne = $this->getJson('/api/zia-chat-logs?page=1&per_page=10');
    $pageOne->assertOk()
      ->assertJsonPath('pagination.current_page', 1)
      ->assertJsonPath('pagination.last_page', 2)
      ->assertJsonPath('pagination.total', 12)
      ->assertJsonCount(10, 'data');

    $pageTwo = $this->getJson('/api/zia-chat-logs?page=2&per_page=10');
    $pageTwo->assertOk()
      ->assertJsonCount(2, 'data')
      ->assertJsonPath('data.0.transcript.user_message', 'message-11');
  });

  it('filters chat logs by created date range', function () {
    actingAsApiUser(createApiUser(['admin']));

    $setCreatedAt = function (string $message, string $createdAt): void {
      $log = ZiaChatLog::query()->create([
        'channel' => ZiaChatLog::CHANNEL_PLUGIN,
        'cap_bucket' => 'plugin_setup',
        'knowledge_pack_id' => 1,
        'model_id' => 'claude-test',
        'transcript' => ['user_message' => $message],
      ]);
      $log->created_at = $createdAt;
      $log->saveQuietly();
    };

    $setCreatedAt('old', '2025-01-10 12:00:00');
    $setCreatedAt('in-range', '2025-01-15 12:00:00');
    $setCreatedAt('new', '2025-02-01 12:00:00');

    $response = $this->getJson('/api/zia-chat-logs?created_from=2025-01-14&created_to=2025-01-20');

    $response->assertOk()
      ->assertJsonPath('pagination.total', 1)
      ->assertJsonPath('data.0.transcript.user_message', 'in-range');
  });
});