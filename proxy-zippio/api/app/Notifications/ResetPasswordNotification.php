<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification implements ShouldQueue
{
  use Queueable;

  public $tries = 3;
  public $backoff = [60, 120, 300];

  public $token;

  public function __construct($token)
  {
    $this->token = $token;
  }

  public function via(object $notifiable): array
  {
    return ['mail'];
  }

  public function toMail(object $notifiable): MailMessage
  {
    $url = config('app.frontend_url').'/auth/reset-password?token='.$this->token.'&email='.$notifiable->email;

    return (new MailMessage)
      ->subject('Сброс пароля на сайте '.config('app.name'))
      ->view('emails.reset_password', [
        'url' => $url,
        'token' => $this->token,
        'notifiable' => $notifiable,
        'expire' => config('auth.passwords.'.config('auth.defaults.passwords').'.expire'),
      ]);
  }

  public function failed(\Throwable $exception): void
  {
    \Log::error('Reset password mail failed', [
      'error' => $exception->getMessage(),
    ]);
  }
}
