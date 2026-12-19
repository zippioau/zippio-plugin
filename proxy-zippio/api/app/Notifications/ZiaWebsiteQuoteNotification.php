<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ZiaWebsiteQuoteNotification extends Notification implements ShouldQueue
{
  use Queueable;

  /**
   * @param  array{name: string, business: string, email: string, phone: string, website: string, recorded_at: string}  $details
   */
  public function __construct(private readonly array $details) {}

  /**
   * @return list<string>
   */
  public function via(object $notifiable): array
  {
    return ['mail'];
  }

  public function toMail(object $notifiable): MailMessage
  {
    return (new MailMessage)
      ->subject('Zia website quote request')
      ->line('Someone asked for a website quote via Zia on zippio.com.au.')
      ->line('Name: '.$this->details['name'])
      ->line('Business: '.$this->details['business'])
      ->line('Email: '.$this->details['email'])
      ->line('Phone: '.$this->details['phone'])
      ->line('Current website: '.$this->details['website'])
      ->line('Date: '.$this->details['recorded_at']);
  }
}