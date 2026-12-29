<?php

namespace App\Services;

use App\Models\ZiaSetting;

class ZiaPriceService
{
  public const PLACEHOLDER_SUBSCRIPTION_MONTHLY = '{{price_subscription_monthly}}';

  public const PLACEHOLDER_SUBSCRIPTION_YEARLY = '{{price_subscription_yearly}}';

  public const PLACEHOLDER_WORDPRESS_TUNE_UP = '{{price_wordpress_tune_up}}';

  public const PLACEHOLDER_PROFESSIONAL_INSTALL = '{{price_professional_install}}';

  /** @deprecated Use {{price_professional_install}} in new content; kept for legacy knowledge packs. */
  public const PLACEHOLDER_INSTALL = '{{price_install}}';

  public const PLACEHOLDER_WEBSITE_QUOTE_FROM = '{{price_website_quote_from}}';

  /** @return list<string> */
  public static function allPlaceholders(): array
  {
    return [
      self::PLACEHOLDER_SUBSCRIPTION_MONTHLY,
      self::PLACEHOLDER_SUBSCRIPTION_YEARLY,
      self::PLACEHOLDER_WORDPRESS_TUNE_UP,
      self::PLACEHOLDER_PROFESSIONAL_INSTALL,
      self::PLACEHOLDER_WEBSITE_QUOTE_FROM,
    ];
  }

  public function substitutePlaceholders(string $text, ZiaSetting $settings): string
  {
    $replacements = $this->placeholderReplacements($settings);

    return str_replace(array_keys($replacements), array_values($replacements), $text);
  }

  /**
   * @return array<string, string>
   */
  public function placeholderReplacements(ZiaSetting $settings): array
  {
    $professionalInstall = $this->formatDisplayAmount($settings->price_professional_install);

    return [
      self::PLACEHOLDER_SUBSCRIPTION_MONTHLY => $this->formatDisplayAmount($settings->price_subscription_monthly),
      self::PLACEHOLDER_SUBSCRIPTION_YEARLY => $this->formatDisplayAmount($settings->price_subscription_yearly),
      self::PLACEHOLDER_WORDPRESS_TUNE_UP => $this->formatDisplayAmount($settings->price_wordpress_tune_up),
      self::PLACEHOLDER_PROFESSIONAL_INSTALL => $professionalInstall,
      self::PLACEHOLDER_INSTALL => $professionalInstall,
      self::PLACEHOLDER_WEBSITE_QUOTE_FROM => $this->formatDisplayAmount($settings->price_website_quote_from),
    ];
  }

  /**
   * Token map for public Zia widget clients (values without `{{ }}` wrappers).
   *
   * @return array{
   *   price_subscription_monthly: string,
   *   price_subscription_yearly: string,
   *   price_wordpress_tune_up: string,
   *   price_professional_install: string,
   *   price_website_quote_from: string,
   *   currency: string,
   * }
   */
  public function publicTokens(ZiaSetting $settings): array
  {
    $replacements = $this->placeholderReplacements($settings);

    return [
      'price_subscription_monthly' => $replacements[self::PLACEHOLDER_SUBSCRIPTION_MONTHLY],
      'price_subscription_yearly' => $replacements[self::PLACEHOLDER_SUBSCRIPTION_YEARLY],
      'price_wordpress_tune_up' => $replacements[self::PLACEHOLDER_WORDPRESS_TUNE_UP],
      'price_professional_install' => $replacements[self::PLACEHOLDER_PROFESSIONAL_INSTALL],
      'price_website_quote_from' => $replacements[self::PLACEHOLDER_WEBSITE_QUOTE_FROM],
      'currency' => $this->resolveCurrencyCode($settings),
    ];
  }

  /**
   * @return array{
   *   monthly: ?float,
   *   yearly: ?float,
   *   wordpress_tune_up: ?float,
   *   professional_install: ?float,
   *   website_quote_from: ?float,
   *   currency: ?string,
   *   source: string,
   * }
   */
  public function resolveForPrompt(ZiaSetting $settings): array
  {
    return [
      'monthly' => $this->amountToFloat($settings->price_subscription_monthly),
      'yearly' => $this->amountToFloat($settings->price_subscription_yearly),
      'wordpress_tune_up' => $this->amountToFloat($settings->price_wordpress_tune_up),
      'professional_install' => $this->amountToFloat($settings->price_professional_install),
      'website_quote_from' => $this->amountToFloat($settings->price_website_quote_from),
      'currency' => $this->resolveCurrencyCode($settings),
      'source' => 'Zia settings',
    ];
  }

  private function resolveCurrencyCode(ZiaSetting $settings): string
  {
    $currency = is_string($settings->price_currency) ? strtolower(trim($settings->price_currency)) : '';

    return $currency !== '' ? $currency : 'aud';
  }

  private function formatDisplayAmount(mixed $amount): string
  {
    $value = $this->amountToFloat($amount);
    if ($value === null) {
      return '';
    }

    $decimals = fmod($value, 1.0) === 0.0 ? 0 : 2;
    $formatted = number_format($value, $decimals, '.', ',');

    return '$'.$formatted;
  }

  private function amountToFloat(mixed $value): ?float
  {
    if (is_int($value) || is_float($value)) {
      return (float) $value;
    }

    if (is_string($value) && is_numeric($value)) {
      return (float) $value;
    }

    return null;
  }
}