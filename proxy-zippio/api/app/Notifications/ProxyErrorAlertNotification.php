<?php

namespace App\Notifications;

use App\Support\ProxyErrorAlertRedactor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ProxyErrorAlertNotification extends Notification implements ShouldQueue
{
  use Queueable;

  public $tries = 3;

  public $backoff = [60, 120, 300];

  public function __construct(
    public string $requestId,
    public string $endpoint,
    public string $failureClass,
    public string $safeMessage,
    public \DateTimeInterface $occurredAt,
  ) {
    $this->safeMessage = ProxyErrorAlertRedactor::redact($safeMessage);
  }

  public function via(object $notifiable): array
  {
    return ['mail'];
  }

  public function toMail(object $notifiable): MailMessage
  {
    $subject = $this->failureClass === 'test'
      ? 'Zippio proxy error alert (test)'
      : 'Zippio proxy error alert';

    return (new MailMessage)
      ->subject($subject)
      ->view('emails.proxy_error_alert', [
        'requestId' => $this->requestId,
        'endpoint' => $this->endpoint,
        'failureClass' => $this->failureClass,
        'safeMessage' => $this->safeMessage,
        'occurredAt' => $this->occurredAt->format(\DateTimeInterface::ATOM),
        'isTest' => $this->failureClass === 'test',
        'appName' => config('app.name'),
      ]);
  }

  public function failed(\Throwable $exception): void
  {
    \Log::error('Proxy error alert notification failed', [
      'request_id' => $this->requestId,
      'endpoint' => $this->endpoint,
      'failure_class' => $this->failureClass,
      'error' => $exception->getMessage(),
    ]);
  }
}
