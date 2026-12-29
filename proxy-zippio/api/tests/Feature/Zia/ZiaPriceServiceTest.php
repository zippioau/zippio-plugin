<?php

use App\Models\ZiaSetting;
use App\Services\ZiaPriceService;

describe('Zia price service', function () {
  it('formats display placeholders from settings', function () {
    $settings = configureZiaSettings([
      'price_subscription_monthly' => 19,
      'price_subscription_yearly' => 189,
      'price_wordpress_tune_up' => 299,
      'price_professional_install' => 299,
      'price_website_quote_from' => 1500,
    ]);

    $service = app(ZiaPriceService::class);
    $replacements = $service->placeholderReplacements($settings);

    expect($replacements[ZiaPriceService::PLACEHOLDER_WORDPRESS_TUNE_UP])->toBe('$299')
      ->and($replacements[ZiaPriceService::PLACEHOLDER_PROFESSIONAL_INSTALL])->toBe('$299')
      ->and($replacements[ZiaPriceService::PLACEHOLDER_INSTALL])->toBe('$299')
      ->and($replacements[ZiaPriceService::PLACEHOLDER_WEBSITE_QUOTE_FROM])->toBe('$1,500')
      ->and($replacements[ZiaPriceService::PLACEHOLDER_SUBSCRIPTION_MONTHLY])->toBe('$19')
      ->and($replacements[ZiaPriceService::PLACEHOLDER_SUBSCRIPTION_YEARLY])->toBe('$189');
  });

  it('substitutes placeholders in knowledge pack text', function () {
    $settings = configureZiaSettings([
      'price_wordpress_tune_up' => 299,
      'price_professional_install' => 350,
      'price_website_quote_from' => 1500,
    ]);

    $service = app(ZiaPriceService::class);
    $text = 'Tune-up {{price_wordpress_tune_up}}. Install {{price_professional_install}}. Website from {{price_website_quote_from}}.';

    expect($service->substitutePlaceholders($text, $settings))
      ->toBe('Tune-up $299. Install $350. Website from $1,500.');
  });

  it('exposes prompt prices from settings only', function () {
    $settings = configureZiaSettings([
      'price_subscription_monthly' => 29,
      'price_subscription_yearly' => 290,
      'price_wordpress_tune_up' => null,
      'price_professional_install' => null,
      'price_website_quote_from' => null,
      'price_currency' => 'aud',
    ]);

    $service = app(ZiaPriceService::class);
    $prices = $service->resolveForPrompt($settings);

    expect($prices)->toMatchArray([
      'monthly' => 29.0,
      'yearly' => 290.0,
      'wordpress_tune_up' => null,
      'professional_install' => null,
      'website_quote_from' => null,
      'currency' => 'aud',
      'source' => 'Zia settings',
    ]);
  });

  it('does not seed catalogue prices when creating the settings row', function () {
    ZiaSetting::query()->delete();

    $settings = ZiaSetting::current();

    expect($settings->price_subscription_monthly)->toBeNull()
      ->and($settings->price_subscription_yearly)->toBeNull()
      ->and($settings->price_wordpress_tune_up)->toBeNull()
      ->and($settings->price_professional_install)->toBeNull()
      ->and($settings->price_website_quote_from)->toBeNull()
      ->and($settings->price_currency)->toBeNull();
  });
});