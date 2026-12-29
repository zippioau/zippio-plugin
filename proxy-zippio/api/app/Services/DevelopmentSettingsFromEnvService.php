<?php

namespace App\Services;

use App\Models\GoogleApiSetting;
use App\Models\ProxyAlertSetting;
use App\Models\ServiceM8Setting;
use App\Models\SmtpSetting;
use App\Models\ZiaSetting;
use App\Support\DevelopmentEnv;
use Illuminate\Support\Facades\File;

class DevelopmentSettingsFromEnvService
{
  public function __construct(
    private readonly GoogleBillingCredentialsStorageService $billingCredentialsStorage,
    private readonly GoogleCloudBillingBalanceService $billingBalanceService,
    private readonly SmtpMailConfigService $smtpMailConfigService,
  ) {}

  public function shouldRun(): bool
  {
    if ($this->isRunningAutomatedTestSuite()) {
      return false;
    }

    return app()->environment(['local', 'development']);
  }

  private function isRunningAutomatedTestSuite(): bool
  {
    if (app()->runningUnitTests()) {
      return true;
    }

    $argv = $_SERVER['argv'] ?? [];

    foreach ($argv as $argument) {
      if (! is_string($argument)) {
        continue;
      }

      if ($argument === 'test' || str_ends_with($argument, '/pest') || str_ends_with($argument, '/phpunit')) {
        return true;
      }
    }

    return false;
  }

  public function apply(): void
  {
    $this->seedGoogleApiSettings();
    $this->seedServiceM8Settings();
    $this->seedSmtpSettings();
    $this->seedProxyAlertSettings();
    $this->seedZiaSettings();
  }

  private function seedGoogleApiSettings(): void
  {
    $attributes = [];

    if (($key = DevelopmentEnv::optionalString('GOOGLE_API_KEY')) !== null) {
      $attributes['google_api_key'] = $key;
    }

    if (($placesEnabled = DevelopmentEnv::optionalBoolean('GOOGLE_API_PLACES_ENABLED')) !== null) {
      $attributes['places_enabled'] = $placesEnabled;
    }

    if (($threshold = DevelopmentEnv::optionalString('GOOGLE_API_MIN_BALANCE_THRESHOLD')) !== null) {
      $attributes['min_balance_threshold'] = $threshold;
    }

    if (($email = DevelopmentEnv::optionalString('GOOGLE_API_BALANCE_NOTIFICATION_EMAIL')) !== null) {
      $attributes['balance_notification_email'] = $email;
    }

    if (($notificationsEnabled = DevelopmentEnv::optionalBoolean('GOOGLE_API_BALANCE_NOTIFICATIONS_ENABLED')) !== null) {
      $attributes['balance_notifications_enabled'] = $notificationsEnabled;
    }

    $settings = GoogleApiSetting::current();

    if ($attributes !== []) {
      $settings->fill($attributes);
      $settings->save();
      $settings = $settings->fresh();
    }

    $credentialsPath = DevelopmentEnv::optionalString('GOOGLE_BILLING_CREDENTIALS_FILE');
    if ($credentialsPath === null || ! File::isReadable($credentialsPath)) {
      return;
    }

    $contents = File::get($credentialsPath);
    $decoded = json_decode($contents, true);

    if (! is_array($decoded) || ! $this->billingCredentialsStorage->validateServiceAccountJson($decoded)) {
      return;
    }

    $settings = $this->billingCredentialsStorage->store($settings, $decoded);

    $billingAccountName = $this->billingBalanceService->resolveBillingAccountNameForProject($decoded);

    if ($billingAccountName !== null) {
      $settings->billing_account_name = $billingAccountName;
      $settings->save();
    }
  }

  private function seedServiceM8Settings(): void
  {
    $attributes = [];

    if (($appId = DevelopmentEnv::optionalString('SERVICEM8_APP_ID')) !== null) {
      $attributes['app_id'] = $appId;
    }

    if (($secret = DevelopmentEnv::optionalString('SERVICEM8_CLIENT_SECRET')) !== null) {
      $attributes['client_secret'] = $secret;
    }

    if (($oauthEnabled = DevelopmentEnv::optionalBoolean('SERVICEM8_OAUTH_ENABLED')) !== null) {
      $attributes['oauth_enabled'] = $oauthEnabled;
    }

    if ($attributes === []) {
      return;
    }

    $settings = ServiceM8Setting::current();
    $settings->fill($attributes);
    $settings->save();
  }

  private function seedSmtpSettings(): void
  {
    $attributes = [];

    if (($host = DevelopmentEnv::optionalString('MAIL_HOST')) !== null) {
      $attributes['host'] = $host;
    }

    if (($port = DevelopmentEnv::optionalInt('MAIL_PORT')) !== null) {
      $attributes['port'] = $port;
    }

    if (($username = DevelopmentEnv::optionalString('MAIL_USERNAME')) !== null) {
      $attributes['username'] = $username;
    }

    if (($password = DevelopmentEnv::optionalString('MAIL_PASSWORD')) !== null) {
      $attributes['password'] = $password;
    }

    if (($fromAddress = DevelopmentEnv::optionalString('MAIL_FROM_ADDRESS')) !== null) {
      $attributes['from_address'] = trim($fromAddress, '"\'');
    }

    if (($fromName = DevelopmentEnv::optionalString('MAIL_FROM_NAME')) !== null) {
      $attributes['from_name'] = trim($fromName, '"\'');
    }

    if ($attributes === []) {
      return;
    }

    $settings = SmtpSetting::current();
    $settings->fill($attributes);
    $settings->save();

    $this->smtpMailConfigService->applyFromDatabase();
  }

  private function seedProxyAlertSettings(): void
  {
    $recipients = DevelopmentEnv::optionalList('PROXY_ALERT_RECIPIENTS');
    $throttleMinutes = DevelopmentEnv::optionalInt('PROXY_ALERT_THROTTLE_MINUTES');

    if ($recipients === null && $throttleMinutes === null) {
      return;
    }

    $settings = ProxyAlertSetting::current();

    if ($recipients !== null) {
      $settings->recipients = $recipients;
    }

    if ($throttleMinutes !== null) {
      $settings->throttle_minutes = $throttleMinutes;
    }

    $settings->save();
  }

  private function seedZiaSettings(): void
  {
    $attributes = [];

    if (($apiKey = DevelopmentEnv::optionalString('ZIA_LLM_API_KEY')) !== null) {
      $attributes['llm_api_key'] = $apiKey;
    }

    if (($apiUrl = DevelopmentEnv::optionalString('ZIA_LLM_API_URL')) !== null) {
      $attributes['llm_api_url'] = $apiUrl;
    }

    if (($format = DevelopmentEnv::optionalString('ZIA_LLM_API_FORMAT')) !== null) {
      if (in_array($format, ZiaSetting::ALLOWED_LLM_API_FORMATS, true)) {
        $attributes['llm_api_format'] = $format;
      }
    }

    if (($modelId = DevelopmentEnv::optionalString('ZIA_LLM_MODEL_ID')) !== null) {
      $attributes['llm_model_id'] = $modelId;
    }

    if (($supportEmail = DevelopmentEnv::optionalString('ZIA_SUPPORT_EMAIL')) !== null) {
      $attributes['support_email'] = $supportEmail;
    }

    if (($installEmail = DevelopmentEnv::optionalString('ZIA_INSTALL_EMAIL')) !== null) {
      $attributes['install_email'] = $installEmail;
    }

    if (($checkoutUrl = DevelopmentEnv::optionalString('ZIA_INSTALL_CHECKOUT_URL')) !== null) {
      $attributes['install_checkout_url'] = $checkoutUrl;
    }

    if (($websitesSeoUrl = DevelopmentEnv::optionalString('ZIA_WEBSITES_SEO_URL')) !== null) {
      $attributes['websites_seo_url'] = $websitesSeoUrl;
    }

    if (($contactUrl = DevelopmentEnv::optionalString('ZIA_CONTACT_URL')) !== null) {
      $attributes['contact_url'] = $contactUrl;
    }

    if (($waitlistEmail = DevelopmentEnv::optionalString('ZIA_WAITLIST_EMAIL')) !== null) {
      $attributes['waitlist_email'] = $waitlistEmail;
    }

    if (($quoteRecipients = DevelopmentEnv::optionalList('ZIA_WEBSITE_QUOTE_RECIPIENTS')) !== null) {
      $attributes['website_quote_recipients'] = $quoteRecipients;
    }

    if (($corsOrigins = DevelopmentEnv::optionalList('ZIA_MARKETING_CORS_ORIGINS')) !== null) {
      $attributes['marketing_cors_origins'] = $corsOrigins;
    }

    if (($priceCurrency = DevelopmentEnv::optionalString('ZIA_PRICE_CURRENCY')) !== null) {
      $attributes['price_currency'] = strtolower($priceCurrency);
    }

    if (($monthly = DevelopmentEnv::optionalFloat('ZIA_PRICE_SUBSCRIPTION_MONTHLY')) !== null) {
      $attributes['price_subscription_monthly'] = $monthly;
    }

    if (($yearly = DevelopmentEnv::optionalFloat('ZIA_PRICE_SUBSCRIPTION_YEARLY')) !== null) {
      $attributes['price_subscription_yearly'] = $yearly;
    }

    $legacyInstall = DevelopmentEnv::optionalFloat('ZIA_PRICE_INSTALL');
    if (($tuneUp = DevelopmentEnv::optionalFloat('ZIA_PRICE_WORDPRESS_TUNE_UP')) !== null) {
      $attributes['price_wordpress_tune_up'] = $tuneUp;
    } elseif ($legacyInstall !== null) {
      $attributes['price_wordpress_tune_up'] = $legacyInstall;
    }

    if (($professionalInstall = DevelopmentEnv::optionalFloat('ZIA_PRICE_PROFESSIONAL_INSTALL')) !== null) {
      $attributes['price_professional_install'] = $professionalInstall;
    } elseif ($legacyInstall !== null) {
      $attributes['price_professional_install'] = $legacyInstall;
    }

    if (($websiteQuoteFrom = DevelopmentEnv::optionalFloat('ZIA_PRICE_WEBSITE_QUOTE_FROM')) !== null) {
      $attributes['price_website_quote_from'] = $websiteQuoteFrom;
    }

    if ($attributes === []) {
      return;
    }

    $settings = ZiaSetting::current();
    $settings->fill($attributes);
    $settings->save();
  }
}