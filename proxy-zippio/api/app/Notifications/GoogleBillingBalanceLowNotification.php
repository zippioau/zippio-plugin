<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class GoogleBillingBalanceLowNotification extends Notification implements ShouldQueue
{
  use Queueable;

  public $tries = 3;

  public $backoff = [60, 120, 300];

  public function __construct(
    public float $balanceUsd,
    public float $thresholdUsd,
    public ?string $billingAccountName = null,
  ) {}

  public function via(object $notifiable): array
  {
    return ['mail'];
  }

  public function toMail(object $notifiable): MailMessage
  {
    return (new MailMessage)
      ->subject('Google Cloud billing balance alert')
      ->view('emails.google_billing_balance_low', [
        'balanceUsd' => $this->balanceUsd,
        'thresholdUsd' => $this->thresholdUsd,
        'billingAccountName' => $this->billingAccountName,
        'appName' => config('app.name'),
      ]);
  }

  public function failed(\Throwable $exception): void
  {
    \Log::error('Google billing balance notification failed', [
      'error' => $exception->getMessage(),
    ]);
  }
}
