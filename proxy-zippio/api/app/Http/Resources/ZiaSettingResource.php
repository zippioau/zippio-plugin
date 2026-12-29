<?php

namespace App\Http\Resources;

use App\Models\ZiaSetting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ZiaSettingResource extends JsonResource
{
  public function toArray(Request $request): array
  {
    /** @var ZiaSetting $settings */
    $settings = $this->resource;

    return [
      'id' => $settings->id,
      'has_llm_api_key' => $settings->hasLlmApiKey(),
      'llm_api_key' => $this->secretValue($settings->llm_api_key),
      'llm_api_url' => $settings->resolveLlmApiUrl(),
      'llm_api_format' => $settings->resolveLlmApiFormat(),
      'llm_model_id' => $settings->llm_model_id,
      'website_daily_cap' => $settings->website_daily_cap,
      'plugin_setup_daily_cap' => $settings->plugin_setup_daily_cap,
      'plugin_post_setup_daily_cap' => $settings->plugin_post_setup_daily_cap,
      'support_email' => $settings->support_email,
      'install_email' => $settings->install_email,
      'install_checkout_url' => $settings->install_checkout_url,
      'websites_seo_url' => $settings->websites_seo_url,
      'contact_url' => $settings->contact_url,
      'waitlist_email' => $settings->waitlist_email,
      'website_quote_recipients' => $settings->website_quote_recipients ?? [],
      'marketing_cors_origins' => $settings->marketing_cors_origins ?? [],
      'price_currency' => is_string($settings->price_currency) && trim($settings->price_currency) !== ''
        ? strtolower(trim($settings->price_currency))
        : null,
      'price_subscription_monthly' => $settings->price_subscription_monthly,
      'price_subscription_yearly' => $settings->price_subscription_yearly,
      'price_wordpress_tune_up' => $settings->price_wordpress_tune_up,
      'price_professional_install' => $settings->price_professional_install,
      'price_website_quote_from' => $settings->price_website_quote_from,
      'updated_at' => $settings->updated_at?->toIso8601String(),
    ];
  }

  private function secretValue(mixed $value): ?string
  {
    if (! is_string($value) || $value === '') {
      return null;
    }

    return $value;
  }
}