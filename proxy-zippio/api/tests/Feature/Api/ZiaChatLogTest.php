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
      ->assertJsonPath('data.0.transcript.screenshot_attached', true);

    $encoded = json_encode($response->json('data'));
    expect($encoded)->not->toContain('sk_live')
      ->and($encoded)->not->toContain('iVBOR');
  });
});