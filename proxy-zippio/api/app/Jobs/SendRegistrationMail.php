<?php

namespace App\Jobs;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendRegistrationMail implements ShouldQueue
{
  use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

  public $tries = 3;
  public $backoff = [60, 120, 300];

  public function __construct(public User $user) {}

  public function handle(): void
  {
    $this->user->sendRegistrationNotification();
  }

  public function failed(\Throwable $exception): void
  {
    \Log::error('SendRegistrationMail job failed', [
      'user_id' => $this->user->id,
      'error' => $exception->getMessage(),
    ]);
  }
}
