<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ZiaWaitlistInterestNotification extends Notification implements ShouldQueue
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
      ->subject('Zia receptionist waitlist interest')
      ->line('Someone registered interest in the Zia AI receptionist waitlist.')
      ->line('Name: '.$this->details['name'])
      ->line('Business: '.$this->details['business'])
      ->line('Email: '.$this->details['email'])
      ->line('Phone: '.$this->details['phone'])
      ->line('Website: '.$this->details['website'])
      ->line('Date: '.$this->details['recorded_at']);
  }
}