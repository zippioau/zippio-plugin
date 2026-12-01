<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RegistrationLoginLinkNotification extends Notification implements ShouldQueue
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
    $url = config('app.frontend_url').'/auth/login';

    return (new MailMessage)
      ->subject('Активация аккаунта на сайте '.config('app.name'))
      ->view('emails.registration_login_link', [
        'url' => $url,
        'lastname' => $notifiable->lastname,
        'firstname' => $notifiable->firstname,
        'appName' => config('app.name'),
      ]);
  }

  public function failed(\Throwable $exception): void
  {
    \Log::error('Registration login link mail failed', [
      'error' => $exception->getMessage(),
    ]);
  }
}
