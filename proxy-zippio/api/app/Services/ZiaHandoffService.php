<?php

namespace App\Services;

use App\Notifications\ZiaWaitlistInterestNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class ZiaHandoffService
{
  public function __construct(
    private readonly ZiaSettingsService $settingsService,
    private readonly ZiaOperatorServiceM8Client $operatorServiceM8,
  ) {}

  /**
   * @param  array{permission: bool, name: string, business: string, email: string, phone: string, website: string}  $validated
   * @return array{message: string}
   */
  public function registerWaitlistInterest(array $validated): array
  {
    $settings = $this->settingsService->current();
    $recordedAt = now()->timezone(config('app.timezone', 'UTC'))->format('Y-m-d H:i:s T');

    $details = [
      'name' => $validated['name'],
      'business' => $validated['business'],
      'email' => $validated['email'],
      'phone' => $validated['phone'],
      'website' => $validated['website'],
      'recorded_at' => $recordedAt,
    ];

    $inbox = (string) $settings->waitlist_email;
    Notification::route('mail', $inbox)->notify(new ZiaWaitlistInterestNotification($details));

    try {
      $this->writeWaitlistToServiceM8($details);
    } catch (\Throwable $exception) {
      Log::error('zia_waitlist_servicem8_failed', [
        'message' => $exception->getMessage(),
        'email' => $details['email'],
      ]);
    }

    return [
      'message' => 'Thanks — we have recorded your interest. We will be in touch when the receptionist launches.',
    ];
  }

  /**
   * @param  array{name: string, business: string, email: string, phone: string, website: string, recorded_at: string}  $details
   */
  private function writeWaitlistToServiceM8(array $details): void
  {
    $companyName = $details['business'] !== '' ? $details['business'] : $details['name'];
    $badgeName = (string) config('zia.waitlist_badge_name', 'Zia waitlist');

    $companyUuid = $this->operatorServiceM8->findCompanyUuidByName($companyName);
    $badgeUuid = $this->operatorServiceM8->findBadgeUuidByName($badgeName)
      ?? $this->operatorServiceM8->createBadge($badgeName);

    if ($badgeUuid === null) {
      throw new \RuntimeException('Unable to resolve ServiceM8 waitlist badge.');
    }

    if ($companyUuid === null) {
      $companyUuid = $this->operatorServiceM8->createCompany([
        'name' => $companyName,
        'website' => $details['website'],
        'badges' => json_encode([$badgeUuid], JSON_THROW_ON_ERROR),
      ]);
    } else {
      $this->operatorServiceM8->applyBadgesToCompany($companyUuid, [$badgeUuid]);
    }

    if ($companyUuid === null) {
      throw new \RuntimeException('Unable to create or find ServiceM8 company.');
    }

    $note = implode("\n", [
      'Zia receptionist waitlist registration',
      'Name: '.$details['name'],
      'Business: '.$details['business'],
      'Email: '.$details['email'],
      'Phone: '.$details['phone'],
      'Website: '.$details['website'],
      'Date: '.$details['recorded_at'],
    ]);

    if (! $this->operatorServiceM8->createNote($companyUuid, $note)) {
      throw new \RuntimeException('Unable to create ServiceM8 note.');
    }
  }
}