<?php

use App\Models\ZiaChatLog;
use App\Models\ZiaKnowledgePack;
use App\Models\ZiaSetting;
use App\Services\FreemiusPlanPriceCache;
use App\Services\ZiaMessageCapService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

describe('ZiaChat plugin proxy', function () {
  beforeEach(function () {
    configureZippioInstallAuthForFeatureTests();
    configureZiaSettings();
    fakeFreemiusApiForInstall();

    ZiaKnowledgePack::query()->create([
      'plugin_version' => '1.0.8',
      'body' => 'Knowledge pack for plugin 1.0.8',
      'is_fallback' => false,
    ]);
    ZiaKnowledgePack::query()->create([
      'plugin_version' => null,
      'body' => 'Fallback marketing pack',
      'is_fallback' => true,
    ]);
  });

  function basePluginChatPayload(array $overrides = []): array
  {
    return array_merge([
      'message' => 'How do I connect ServiceM8?',
      'plugin_version' => '1.0.8',
      'cap_mode' => 'setup',
      'context' => [
        'wizard_step' => 8,
        'wizard_status' => 'in_progress',
        'wordpress_version' => '6.7.2',
        'php_version' => '8.2.0',
        'error_text' => '',
      ],
      'history' => [],
    ], $overrides);
  }

  function fakeClaudeReply(string $text = 'Try the Connect ServiceM8 step next.'): void
  {
    Http::fake(function ($request) use ($text) {
      $url = $request->url();

      if (str_contains($url, 'api.freemius.com')) {
        return freemiusHttpFakeHandler()($request);
      }

      if (str_contains($url, 'api.anthropic.com') || str_contains($url, '/v1/messages')) {
        return Http::response([
          'content' => [
            ['type' => 'text', 'text' => $text],
          ],
        ], 200);
      }

      if (str_contains($url, '/chat/completions')) {
        return Http::response([
          'choices' => [
            ['message' => ['role' => 'assistant', 'content' => $text]],
          ],
        ], 200);
      }

      return Http::response('not found', 404);
    });
  }

  it('requires install authentication', function () {
    $payload = basePluginChatPayload();

    $response = $this->postJson(proxyZiaPluginChatPath(), $payload);

    $response->assertUnauthorized();
  });

  it('includes Stage 1 persona rules in the cached system block', function () {
    fakeClaudeReply('Next step coming up.');

    $payload = basePluginChatPayload();

    $this->postJson(
      proxyZiaPluginChatPath(),
      $payload,
      ziaPluginChatAuthHeaders($payload),
    )->assertOk();

    Http::assertSent(function ($request) {
      if (! str_contains($request->url(), 'api.anthropic.com')) {
        return false;
      }

      $system = $request->data()['system'] ?? [];
      $firstBlock = is_array($system[0] ?? null) ? (string) ($system[0]['text'] ?? '') : '';

      return ($system[0]['cache_control']['type'] ?? null) === 'ephemeral'
        && str_contains($firstBlock, 'BUTCON Pty Ltd')
        && str_contains($firstBlock, 'not made by ServiceM8')
        && str_contains($firstBlock, '7-day free trial')
        && str_contains($firstBlock, 'Never tell customers to update WordPress')
        && str_contains($firstBlock, 'Never tell customers their WordPress or PHP version does not exist')
        && str_contains($firstBlock, 'Install button')
        && str_contains($firstBlock, 'Never name Butler Build')
        && str_contains($firstBlock, 'websites_seo')
        && str_contains($firstBlock, '"handoff"')
        && str_contains($firstBlock, 'waitlist')
        && str_contains($firstBlock, 'website_quote')
        && str_contains($firstBlock, 'install');
    });
  });

  it('returns a Claude reply and logs a redacted transcript', function () {
    Cache::put(FreemiusPlanPriceCache::CACHE_KEY, [
      'monthly' => 29.0,
      'yearly' => 290.0,
      'currency' => 'aud',
      'fetched_at' => now()->toIso8601String(),
    ], now()->addDay());

    fakeClaudeReply('Check the ServiceM8 step in your wizard.');

    $payload = basePluginChatPayload([
      'message' => 'My password=Secret99 please help',
    ]);

    $response = $this->postJson(
      proxyZiaPluginChatPath(),
      $payload,
      ziaPluginChatAuthHeaders($payload),
    );

    $response->assertOk()
      ->assertJsonPath('reply', 'Check the ServiceM8 step in your wizard.')
      ->assertJsonPath('handoff', null)
      ->assertJsonPath('model_id', ZiaSetting::DEFAULT_LLM_MODEL_ID);

    Http::assertSent(function ($request) {
      if (! str_contains($request->url(), 'api.anthropic.com')) {
        return false;
      }

      $body = $request->data();
      $systemText = json_encode($body['system'] ?? []);

      return ($body['model'] ?? null) === ZiaSetting::DEFAULT_LLM_MODEL_ID
        && str_contains((string) $systemText, 'Knowledge pack for plugin 1.0.8')
        && str_contains((string) $systemText, 'Monthly: AUD 29');
    });

    $log = ZiaChatLog::query()->first();
    expect($log)->not->toBeNull()
      ->and($log->cap_bucket)->toBe(ZiaMessageCapService::BUCKET_PLUGIN_SETUP)
      ->and($log->transcript['user_message'])->toBe('My password=[REDACTED] please help')
      ->and($log->transcript['assistant_reply'])->toBe('Check the ServiceM8 step in your wizard.');
  });

  it('parses structured handoff from a JSON model payload', function () {
    $modelPayload = json_encode([
      'reply' => 'Happy to register your interest.',
      'handoff' => 'waitlist',
    ], JSON_THROW_ON_ERROR);

    fakeClaudeReply($modelPayload);

    $payload = basePluginChatPayload();

    $response = $this->postJson(
      proxyZiaPluginChatPath(),
      $payload,
      ziaPluginChatAuthHeaders($payload),
    );

    $response->assertOk()
      ->assertJsonPath('reply', 'Happy to register your interest.')
      ->assertJsonPath('handoff', 'waitlist');

    expect($response->json('reply'))->not->toContain('"handoff"');

    $log = ZiaChatLog::query()->first();
    expect($log->transcript['assistant_reply'])->toBe('Happy to register your interest.');
  });

  it('returns handoff null when the model JSON has an invalid handoff value', function () {
    $invalidHandoff = json_encode([
      'reply' => 'Plain help text.',
      'handoff' => 'unsupported',
    ], JSON_THROW_ON_ERROR);

    fakeClaudeReply($invalidHandoff);

    $payload = basePluginChatPayload();

    $this->postJson(
      proxyZiaPluginChatPath(),
      $payload,
      ziaPluginChatAuthHeaders($payload),
    )
      ->assertOk()
      ->assertJsonPath('reply', 'Plain help text.')
      ->assertJsonPath('handoff', null);
  });

  it('returns handoff null when the model JSON includes extra keys', function () {
    $extraKeys = json_encode([
      'reply' => 'Still helpful.',
      'handoff' => 'install',
      'debug' => true,
    ], JSON_THROW_ON_ERROR);

    fakeClaudeReply($extraKeys);

    $payload = basePluginChatPayload();

    $this->postJson(
      proxyZiaPluginChatPath(),
      $payload,
      ziaPluginChatAuthHeaders($payload),
    )
      ->assertOk()
      ->assertJsonPath('reply', 'Still helpful.')
      ->assertJsonPath('handoff', null);
  });

  it('uses the saved Claude model id on the next request', function () {
    configureZiaSettings(['llm_model_id' => 'claude-test-model-v9']);
    fakeClaudeReply('OK');

    $payload = basePluginChatPayload();

    $this->postJson(
      proxyZiaPluginChatPath(),
      $payload,
      ziaPluginChatAuthHeaders($payload),
    )->assertOk();

    Http::assertSent(function ($request) {
      return str_contains($request->url(), 'api.anthropic.com')
        && ($request->data()['model'] ?? null) === 'claude-test-model-v9';
    });
  });

  it('posts to the saved messages API URL from Zia settings', function () {
    $customApiUrl = 'https://llm-proxy.example.com/v1/messages';
    configureZiaSettings(['llm_api_url' => $customApiUrl]);
    fakeClaudeReply('Custom endpoint reply');

    $payload = basePluginChatPayload();

    $this->postJson(
      proxyZiaPluginChatPath(),
      $payload,
      ziaPluginChatAuthHeaders($payload),
    )->assertOk();

    Http::assertSent(fn ($request) => $request->url() === $customApiUrl);
  });

  it('uses the OpenAI-compatible driver when that API format is selected', function () {
    $openAiUrl = 'https://api.deepseek.com/v1/chat/completions';
    configureZiaSettings([
      'llm_api_format' => ZiaSetting::LLM_API_FORMAT_OPENAI_CHAT_COMPLETIONS,
      'llm_api_url' => $openAiUrl,
      'llm_model_id' => 'deepseek-chat',
    ]);
    fakeClaudeReply('DeepSeek reply');

    $payload = basePluginChatPayload();

    $this->postJson(
      proxyZiaPluginChatPath(),
      $payload,
      ziaPluginChatAuthHeaders($payload),
    )->assertOk()
      ->assertJsonPath('reply', 'DeepSeek reply');

    Http::assertSent(function ($request) use ($openAiUrl) {
      if ($request->url() !== $openAiUrl) {
        return false;
      }

      $messages = $request->data()['messages'] ?? [];

      return is_array($messages)
        && ($messages[0]['role'] ?? '') === 'system'
        && $request->hasHeader('Authorization');
    });
  });

  it('selects the pack for a rolled-back plugin version', function () {
    ZiaKnowledgePack::query()->create([
      'plugin_version' => '1.0.5',
      'body' => 'Older pack for rollback test',
      'is_fallback' => false,
    ]);

    fakeClaudeReply('Rollback pack reply');

    $payload = basePluginChatPayload(['plugin_version' => '1.0.5']);

    $this->postJson(
      proxyZiaPluginChatPath(),
      $payload,
      ziaPluginChatAuthHeaders($payload),
    )->assertOk();

    Http::assertSent(function ($request) {
      if (! str_contains($request->url(), 'api.anthropic.com')) {
        return false;
      }

      return str_contains(json_encode($request->data()['system'] ?? []), 'Older pack for rollback test');
    });
  });

  it('returns an operator-facing error and does not call Claude when the key is missing', function () {
    $settings = ZiaSetting::current();
    $settings->llm_api_key = null;
    $settings->save();

    $payload = basePluginChatPayload();

    $response = $this->postJson(
      proxyZiaPluginChatPath(),
      $payload,
      ziaPluginChatAuthHeaders($payload),
    );

    $response->assertStatus(503)
      ->assertJsonFragment(['message' => 'Claude API is not configured. Add an API key in Zia settings on the proxy.']);

    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'api.anthropic.com'));
  });
});

describe('ZiaCap plugin daily limits', function () {
  beforeEach(function () {
    configureZippioInstallAuthForFeatureTests();
    configureZiaSettings(['plugin_setup_daily_cap' => 2, 'plugin_post_setup_daily_cap' => 1]);
    fakeFreemiusApiForInstall();

    ZiaKnowledgePack::query()->create([
      'plugin_version' => '1.0.8',
      'body' => 'Cap test pack',
      'is_fallback' => false,
    ]);
    ZiaKnowledgePack::query()->create([
      'plugin_version' => null,
      'body' => 'Fallback',
      'is_fallback' => true,
    ]);
  });

  it('refuses setup chat when the per-licence daily setup cap is reached', function () {
    Http::fake(function ($request) {
      if (str_contains($request->url(), 'api.freemius.com')) {
        return freemiusHttpFakeHandler()($request);
      }

      if (str_contains($request->url(), 'api.anthropic.com')) {
        return Http::response([
          'content' => [['type' => 'text', 'text' => 'Hi']],
        ], 200);
      }

      return Http::response('not found', 404);
    });

    $payload = [
      'message' => 'Hello',
      'plugin_version' => '1.0.8',
      'cap_mode' => 'setup',
    ];

    $this->postJson(proxyZiaPluginChatPath(), $payload, ziaPluginChatAuthHeaders($payload))->assertOk();
    $this->postJson(proxyZiaPluginChatPath(), $payload, ziaPluginChatAuthHeaders($payload))->assertOk();

    $response = $this->postJson(
      proxyZiaPluginChatPath(),
      $payload,
      ziaPluginChatAuthHeaders($payload),
    );

    $response->assertStatus(429);
  });

  it('applies the post-setup cap separately from setup', function () {
    Http::fake(function ($request) {
      if (str_contains($request->url(), 'api.freemius.com')) {
        return freemiusHttpFakeHandler()($request);
      }

      if (str_contains($request->url(), 'api.anthropic.com')) {
        return Http::response([
          'content' => [['type' => 'text', 'text' => 'Hi']],
        ], 200);
      }

      return Http::response('not found', 404);
    });

    $payload = [
      'message' => 'Need help',
      'plugin_version' => '1.0.8',
      'cap_mode' => 'post_setup',
    ];

    $this->postJson(proxyZiaPluginChatPath(), $payload, ziaPluginChatAuthHeaders($payload))->assertOk();

    $response = $this->postJson(
      proxyZiaPluginChatPath(),
      $payload,
      ziaPluginChatAuthHeaders($payload),
    );

    $response->assertStatus(429);
  });

  it('exposes plugin widget support url from Zia settings', function () {
    configureZiaSettings([
      'support_email' => 'support@zippio.com.au',
    ]);

    $response = $this->getJson(proxyZiaPluginConfigPath(), ziaPluginConfigAuthHeaders());

    $response->assertOk()
      ->assertJsonPath('support_url', 'mailto:support@zippio.com.au');
  });
});

describe('Zia plugin chat install auth', function () {
  beforeEach(function () {
    configureZippioInstallAuthForFeatureTests();
    configureZiaSettings();
  });

  function pluginChatPayloadForAuth(): array
  {
    return [
      'message' => 'Hello',
      'plugin_version' => '1.0.8',
      'cap_mode' => 'setup',
      'history' => [],
    ];
  }

  it('rejects plugin chat with an invalid install signature', function () {
    fakeFreemiusApiForInstall();

    $payload = pluginChatPayloadForAuth();
    $headers = ziaPluginChatAuthHeaders($payload);
    $headers['X-Zippio-Signature'] = str_repeat('0', 64);

    $this->postJson(proxyZiaPluginChatPath(), $payload, $headers)
      ->assertUnauthorized()
      ->assertJson(['message' => 'Unauthorized']);

    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'api.anthropic.com'));
  });

  it('allows plugin chat when the install licence is an active trial', function () {
    Cache::flush();

    ZiaKnowledgePack::query()->create([
      'plugin_version' => '1.0.8',
      'body' => 'Knowledge pack for plugin 1.0.8',
      'is_fallback' => false,
    ]);
    ZiaKnowledgePack::query()->create([
      'plugin_version' => null,
      'body' => 'Fallback marketing pack',
      'is_fallback' => true,
    ]);

    $trialLicense = [
      'id' => '99',
      'is_cancelled' => false,
      'is_trial' => true,
      'expiration' => gmdate('Y-m-d H:i:s', time() + 7 * 86_400),
    ];

    Http::fake(function ($request) use ($trialLicense) {
      $url = $request->url();

      if (str_contains($url, 'api.freemius.com')) {
        if (str_contains($url, 'licenses.json')) {
          return Http::response(['licenses' => [$trialLicense]], 200);
        }

        return freemiusHttpFakeHandler()($request);
      }

      if (str_contains($url, 'api.anthropic.com') || str_contains($url, '/v1/messages')) {
        return Http::response([
          'content' => [
            ['type' => 'text', 'text' => 'Trial chat reply.'],
          ],
        ], 200);
      }

      if (str_contains($url, '/chat/completions')) {
        return Http::response([
          'choices' => [
            ['message' => ['role' => 'assistant', 'content' => 'Trial chat reply.']],
          ],
        ], 200);
      }

      return Http::response('not found', 404);
    });

    $payload = pluginChatPayloadForAuth();

    $this->postJson(
      proxyZiaPluginChatPath(),
      $payload,
      ziaPluginChatAuthHeaders($payload),
    )
      ->assertOk()
      ->assertJsonPath('reply', 'Trial chat reply.');
  });

  it('rejects plugin chat when the install licence is inactive', function () {
    Cache::flush();

    $inactiveLicense = [
      'id' => '99',
      'is_cancelled' => true,
      'expiration' => null,
    ];

    Http::fake(function ($request) use ($inactiveLicense) {
      $url = $request->url();
      if (! str_contains($url, 'api.freemius.com')) {
        return Http::response('not found', 404);
      }

      if (str_contains($url, '/installs/12345.json')) {
        return Http::response(freemiusInstallPayloadForFeature(), 200);
      }

      if (str_contains($url, 'licenses.json')) {
        return Http::response(['licenses' => [$inactiveLicense]], 200);
      }

      return Http::response('not found', 404);
    });

    $payload = pluginChatPayloadForAuth();

    $this->postJson(
      proxyZiaPluginChatPath(),
      $payload,
      ziaPluginChatAuthHeaders($payload),
    )
      ->assertForbidden()
      ->assertJson(['message' => 'License required']);

    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'api.anthropic.com'));
  });
});