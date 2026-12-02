<?php

namespace App\Services;

use App\Models\ProxyAlertSetting;
use App\Models\SmtpSetting;
use App\Notifications\ProxyErrorAlertNotification;
use App\Support\ProxyErrorAlertRedactor;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Throwable;

class ProxyErrorAlertService
{
  private const MAIL_SKIP_LOG_CACHE_KEY = 'proxy_error_alert:mail_not_configured_logged';

  private const MAIL_SKIP_LOG_TTL_SECONDS = 300;

  public function maybeNotify(
    string $endpoint,
    string $failureClass,
    string $safeMessage,
    ?string $requestId = null,
  ): bool {
    $settings = ProxyAlertSetting::current();
    $recipientOne = is_string($settings->recipient_one) ? trim($settings->recipient_one) : '';
    $recipientTwo = is_string($settings->recipient_two) ? trim($settings->recipient_two) : '';

    if ($recipientOne === '' || $recipientTwo === '') {
      return false;
    }

    if (! $this->mailIsConfigured()) {
      if (! Cache::has(self::MAIL_SKIP_LOG_CACHE_KEY)) {
        Log::warning('Proxy error alert skipped: mail is not configured');
        Cache::put(self::MAIL_SKIP_LOG_CACHE_KEY, true, self::MAIL_SKIP_LOG_TTL_SECONDS);
      }

      return false;
    }

    $throttleKey = $this->throttleCacheKey($endpoint, $failureClass);
    if (Cache::has($throttleKey)) {
      return false;
    }

    $requestId = $this->resolveRequestId($requestId);
    $redactedMessage = ProxyErrorAlertRedactor::redact($safeMessage);

    Log::error('Proxy external failure', [
      'request_id' => $requestId,
      'endpoint' => $endpoint,
      'failure_class' => $failureClass,
      'safe_message' => $redactedMessage,
    ]);

    $occurredAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

    try {
      Notification::route('mail', [$recipientOne, $recipientTwo])->notify(
        new ProxyErrorAlertNotification(
          $requestId,
          $endpoint,
          $failureClass,
          $safeMessage,
          $occurredAt,
        )
      );
    } catch (Throwable $exception) {
      Log::error('Proxy error alert enqueue failed', [
        'request_id' => $requestId,
        'endpoint' => $endpoint,
        'failure_class' => $failureClass,
        'error' => $exception->getMessage(),
      ]);

      return false;
    }

    Cache::put($throttleKey, true, $settings->throttle_minutes * 60);

    return true;
  }

  public function mailIsConfiguredForAlerts(): bool
  {
    return $this->mailIsConfigured();
  }

  public function hasBothRecipientsConfigured(): bool
  {
    $settings = ProxyAlertSetting::current();
    $recipientOne = is_string($settings->recipient_one) ? trim($settings->recipient_one) : '';
    $recipientTwo = is_string($settings->recipient_two) ? trim($settings->recipient_two) : '';

    return $recipientOne !== '' && $recipientTwo !== '';
  }

  public function throttleCacheKey(string $endpoint, string $failureClass): string
  {
    return 'proxy_error_alert:'.hash('sha256', $endpoint.'|'.$failureClass);
  }

  private function resolveRequestId(?string $requestId): string
  {
    if (is_string($requestId) && $requestId !== '') {
      return $requestId;
    }

    $fromRequest = request()->attributes->get('proxy_alert_request_id');

    if (is_string($fromRequest) && $fromRequest !== '') {
      return $fromRequest;
    }

    return (string) Str::uuid();
  }

  private function mailIsConfigured(): bool
  {
    $defaultMailer = config('mail.default');
    if (in_array($defaultMailer, ['log', 'array'], true)) {
      return true;
    }

    if (SmtpSetting::current()->isConfigured()) {
      return true;
    }

    $smtpHost = config('mail.mailers.smtp.host');

    return is_string($smtpHost) && $smtpHost !== '';
  }
}