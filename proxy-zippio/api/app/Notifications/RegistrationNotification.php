<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RegistrationNotification extends Notification implements ShouldQueue
{
  use Queueable;

  public $tries = 3;
  public $backoff = [60, 120, 300];

  public function via(object $notifiable): array
  {
    return ['mail'];
  }

  public function toMail(object $notifiable): MailMessage
  {
    $url = config('app.frontend_url').'/auth/verify-email?token='.$notifiable->verification_token.'&email='.urlencode($notifiable->email);

    return (new MailMessage)
      ->subject('Подтверждение регистрации на сайте '.config('app.name'))
      ->view('emails.register', [
        'url' => $url,
        'lastname' => $notifiable->lastname,
        'firstname' => $notifiable->firstname,
        'appName' => config('app.name'),
      ]);
  }

  public function failed(\Throwable $exception): void
  {
    \Log::error('Registration mail failed', [
      'error' => $exception->getMessage(),
    ]);
  }
}