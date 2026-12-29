<?php

use App\Models\ZiaKnowledgePack;
use Database\Seeders\ZiaKnowledgePackSeeder;
use App\Services\ZiaKnowledgePackSelector;

function assertPackUsesPricePlaceholdersNotHardcodedSubscriptions(string $body): void
{
  expect($body)->toContain('{{price_wordpress_tune_up}}')
    ->and($body)->toContain('{{price_professional_install}}')
    ->and($body)->toContain('7-day free trial')
    ->and($body)->not->toContain('$19')
    ->and($body)->not->toContain('$189');
}

describe('Zia knowledge pack seed data', function () {
  it('does not ship a 1.0.7 pack source file on disk', function () {
    expect(is_readable(resource_path('zia/packs/1.0.7.md')))->toBeFalse();
  });

  it('does not insert a 1.0.7 row when seeding', function () {
    $this->seed(ZiaKnowledgePackSeeder::class);

    expect(ZiaKnowledgePack::query()->where('plugin_version', '1.0.7')->exists())->toBeFalse();
  });

  it('preserves a pre-existing 1.0.7 pack row when seeding', function () {
    ZiaKnowledgePack::query()->create([
      'plugin_version' => '1.0.7',
      'body' => 'Legacy operator pack',
      'is_fallback' => false,
    ]);

    $this->seed(ZiaKnowledgePackSeeder::class);

    $legacy = ZiaKnowledgePack::query()->where('plugin_version', '1.0.7')->first();
    expect($legacy)->not->toBeNull()
      ->and($legacy->body)->toBe('Legacy operator pack');
  });

  it('seeds 1.0.8 when the seed_plugin_version config key is missing', function () {
    $zia = config('zia');
    unset($zia['seed_plugin_version']);
    config(['zia' => $zia]);

    $this->seed(ZiaKnowledgePackSeeder::class);

    expect(ZiaKnowledgePack::query()->where('plugin_version', '1.0.8')->exists())->toBeTrue();
  });

  it('seeds fallback and plugin version rows from disk', function () {
    $this->seed(ZiaKnowledgePackSeeder::class);

    expect(ZiaKnowledgePack::query()->where('is_fallback', true)->exists())->toBeTrue()
      ->and(ZiaKnowledgePack::query()->where('plugin_version', '1.0.8')->exists())->toBeTrue();
  });

  it('seeds the 1.0.8 plugin pack with Stage 1 guidance', function () {
    $this->seed(ZiaKnowledgePackSeeder::class);

    $versionBody = (string) ZiaKnowledgePack::query()->where('plugin_version', '1.0.8')->value('body');
    $emailDeliveryPos = strpos($versionBody, 'Email delivery');
    $formNotificationsPos = strpos($versionBody, 'Form email notifications');
    $customerEmailPos = strpos($versionBody, 'Customer email');

    expect($emailDeliveryPos)->not->toBeFalse()
      ->and($formNotificationsPos)->not->toBeFalse()
      ->and($customerEmailPos)->not->toBeFalse()
      ->and($emailDeliveryPos)->toBeLessThan($formNotificationsPos)
      ->and($formNotificationsPos)->toBeLessThan($customerEmailPos);

    assertPackUsesPricePlaceholdersNotHardcodedSubscriptions($versionBody);

    expect($versionBody)->toContain('6.7.2')
      ->and($versionBody)->toContain('8.2')
      ->and($versionBody)->toContain('screenshot')
      ->and($versionBody)->toContain('book-a-quote-visit')
      ->and($versionBody)->toContain('minimum notice')
      ->and($versionBody)->toContain('no same-day')
      ->and($versionBody)->toContain('Never advise DIY WordPress')
      ->and($versionBody)->toContain('licence screen')
      ->and($versionBody)->toContain('live plugin context')
      ->and($versionBody)->toContain('does not exist')
      ->and($versionBody)->toContain('7.x')
      ->and($versionBody)->toContain('Match my website')
      ->and($versionBody)->toContain('shortcode')
      ->and($versionBody)->toContain('test enquiry')
      ->and($versionBody)->toContain('prices in the system prompt')
      ->and($versionBody)->toContain('Butler Build')
      ->and($versionBody)->toContain('not made by ServiceM8')
      ->and($versionBody)->toContain('receptionist')
      ->and($versionBody)->toContain('Install button')
      ->and($versionBody)->toContain('Handoff field (plugin widget)')
      ->and($versionBody)->toContain('`install`')
      ->and($versionBody)->toContain('`waitlist`')
      ->and($versionBody)->toContain('Never set `waitlist`')
      ->and($versionBody)->toContain('wizard steps 1–10');
  });

  it('seeds the fallback pack with Stage 1 site-check guidance', function () {
    $this->seed(ZiaKnowledgePackSeeder::class);

    $fallbackBody = (string) ZiaKnowledgePack::query()->where('is_fallback', true)->value('body');
    $emailDeliveryPos = strpos($fallbackBody, 'Email delivery');
    $formNotificationsPos = strpos($fallbackBody, 'Form email notifications');
    $customerEmailPos = strpos($fallbackBody, 'Customer email');

    expect($emailDeliveryPos)->not->toBeFalse()
      ->and($formNotificationsPos)->not->toBeFalse()
      ->and($customerEmailPos)->not->toBeFalse()
      ->and($emailDeliveryPos)->toBeLessThan($formNotificationsPos)
      ->and($formNotificationsPos)->toBeLessThan($customerEmailPos);

    expect($fallbackBody)->toContain('WordPress version first, then PHP')
      ->and($fallbackBody)->toContain('does not exist')
      ->and($fallbackBody)->toContain('7.x')
      ->and($fallbackBody)->toContain('one at a time')
      ->and($fallbackBody)->toContain('screenshot')
      ->and($fallbackBody)->toContain('Websites & SEO')
      ->and($fallbackBody)->toContain('`websites_seo`')
      ->and($fallbackBody)->toContain('`contact`')
      ->and($fallbackBody)->toContain('Interested in a new website? From {{price_website_quote_from}}')
      ->and($fallbackBody)->toContain('book-a-quote-visit')
      ->and($fallbackBody)->toContain('Register interest')
      ->and($fallbackBody)->toContain('Handoff field (website widget)')
      ->and($fallbackBody)->toContain('`website_quote`')
      ->and($fallbackBody)->toContain('`install`');

    assertPackUsesPricePlaceholdersNotHardcodedSubscriptions($fallbackBody);
    expect($fallbackBody)->toContain('{{price_website_quote_from}}');
  });

  it('selects seeded packs for version and website chat', function () {
    $this->seed(ZiaKnowledgePackSeeder::class);
    $selector = app(ZiaKnowledgePackSelector::class);

    $seededEight = (string) ZiaKnowledgePack::query()->where('plugin_version', '1.0.8')->value('body');
    $seededFallback = (string) ZiaKnowledgePack::query()->where('is_fallback', true)->value('body');

    expect($selector->packForVersion('1.0.8')->body)->toBe($seededEight)
      ->and($selector->packForVersion('1.0.7')->body)->toBe($seededFallback)
      ->and($selector->packForWebsite()->body)->toBe($seededFallback);
  });
});

describe('Zia knowledge packs admin API', function () {
  beforeEach(function () {
    seedRolesAndPermissions();
  });

  it('requires authentication to list packs', function () {
    $response = $this->getJson('/api/zia-knowledge-packs');

    $response->assertUnauthorized();
  });

  it('forbids users without show permission', function () {
    $user = createApiUser(['operator']);
    actingAsApiUser($user);

    $response = $this->getJson('/api/zia-knowledge-packs');

    $response->assertForbidden();
  });

  it('lists packs for users with show permission', function () {
    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    ZiaKnowledgePack::query()->create([
      'plugin_version' => '1.0.0',
      'body' => 'Pack for 1.0.0',
      'is_fallback' => false,
    ]);
    ZiaKnowledgePack::query()->create([
      'plugin_version' => null,
      'body' => 'Fallback pack',
      'is_fallback' => true,
    ]);

    $response = $this->getJson('/api/zia-knowledge-packs');

    $response->assertOk()
      ->assertJsonPath('success', true)
      ->assertJsonCount(2, 'data');
  });

  it('creates a versioned pack for users with create permission', function () {
    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $response = $this->postJson('/api/zia-knowledge-packs', [
      'plugin_version' => '1.0.7',
      'body' => 'Wizard steps for 1.0.7',
    ]);

    $response->assertCreated()
      ->assertJsonPath('success', true)
      ->assertJsonPath('data.plugin_version', '1.0.7')
      ->assertJsonPath('data.body', 'Wizard steps for 1.0.7')
      ->assertJsonPath('data.is_fallback', false);

    expect(ZiaKnowledgePack::query()->where('plugin_version', '1.0.7')->exists())->toBeTrue();
  });

  it('creates a fallback pack', function () {
    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $response = $this->postJson('/api/zia-knowledge-packs', [
      'body' => 'Marketing fallback',
      'is_fallback' => true,
    ]);

    $response->assertCreated()
      ->assertJsonPath('data.is_fallback', true)
      ->assertJsonPath('data.plugin_version', null);
  });

  it('marks one pack as fallback when updating', function () {
    $user = createApiUser(['admin']);
    actingAsApiUser($user);

    $first = ZiaKnowledgePack::query()->create([
      'plugin_version' => null,
      'body' => 'Old fallback',
      'is_fallback' => true,
    ]);
    $second = ZiaKnowledgePack::query()->create([
      'plugin_version' => '1.0.0',
      'body' => 'Version pack',
      'is_fallback' => false,
    ]);

    $response = $this->putJson('/api/zia-knowledge-packs/'.$second->id, [
      'is_fallback' => true,
      'body' => 'Now fallback',
    ]);

    $response->assertOk()
      ->assertJsonPath('data.is_fallback', true);

    expect($first->fresh()->is_fallback)->toBeFalse()
      ->and($second->fresh()->is_fallback)->toBeTrue();
  });

  it('forbids create without permission', function () {
    $user = createApiUser(['operator']);
    actingAsApiUser($user);

    $response = $this->postJson('/api/zia-knowledge-packs', [
      'plugin_version' => '1.0.0',
      'body' => 'Nope',
    ]);

    $response->assertForbidden();
  });
});

describe('Zia knowledge pack version selection', function () {
  beforeEach(function () {
    seedRolesAndPermissions();
  });

  function seedPacksForSelection(): void
  {
    ZiaKnowledgePack::query()->create([
      'plugin_version' => '1.0.5',
      'body' => 'Pack 1.0.5',
      'is_fallback' => false,
    ]);
    ZiaKnowledgePack::query()->create([
      'plugin_version' => '1.0.7',
      'body' => 'Pack 1.0.7',
      'is_fallback' => false,
    ]);
    ZiaKnowledgePack::query()->create([
      'plugin_version' => null,
      'body' => 'Fallback pack',
      'is_fallback' => true,
    ]);
  }

  it('returns the exact version pack when it exists', function () {
    seedPacksForSelection();
    $selector = app(ZiaKnowledgePackSelector::class);

    $pack = $selector->packForVersion('1.0.7');

    expect($pack->body)->toBe('Pack 1.0.7');
  });

  it('uses the newest pack at or below the reported version when exact match is missing', function () {
    seedPacksForSelection();
    $selector = app(ZiaKnowledgePackSelector::class);

    $pack = $selector->packForVersion('1.0.6');

    expect($pack->body)->toBe('Pack 1.0.5');
  });

  it('uses the newest pack at or below when the reported version is newer than any pack', function () {
    seedPacksForSelection();
    $selector = app(ZiaKnowledgePackSelector::class);

    $pack = $selector->packForVersion('2.0.0');

    expect($pack->body)->toBe('Pack 1.0.7');
  });

  it('uses the fallback when the reported version is older than every pack', function () {
    seedPacksForSelection();
    $selector = app(ZiaKnowledgePackSelector::class);

    $pack = $selector->packForVersion('1.0.0');

    expect($pack->body)->toBe('Fallback pack');
  });

  it('serves a pack after rollback when that version still exists', function () {
    seedPacksForSelection();
    $selector = app(ZiaKnowledgePackSelector::class);

    $pack = $selector->packForVersion('1.0.5');

    expect($pack->body)->toBe('Pack 1.0.5');
  });

  it('uses the fallback pack for website chat', function () {
    seedPacksForSelection();
    $selector = app(ZiaKnowledgePackSelector::class);

    $pack = $selector->packForWebsite();

    expect($pack->body)->toBe('Fallback pack');
  });
});