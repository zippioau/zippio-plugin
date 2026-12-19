<?php

namespace App\Services;

use App\Notifications\ZiaWaitlistInterestNotification;
use App\Notifications\ZiaWebsiteQuoteNotification;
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
   * @param  array{name: string, business: string, email: string, phone: string, website: string}  $validated
   * @return array{message: string}
   */
  public function registerWebsiteQuote(array $validated): array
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

    $recipients = array_values(array_filter(
      is_array($settings->website_quote_recipients) ? $settings->website_quote_recipients : [],
      static fn ($email) => is_string($email) && $email !== '',
    ));

    if ($recipients !== []) {
      Notification::route('mail', $recipients)->notify(new ZiaWebsiteQuoteNotification($details));
    }

    try {
      $this->writeWebsiteQuoteToServiceM8($details);
    } catch (\Throwable $exception) {
      Log::error('zia_website_quote_servicem8_failed', [
        'message' => $exception->getMessage(),
        'email' => $details['email'],
      ]);
    }

    return [
      'message' => 'Thanks — we have recorded your quote request. Our team will be in touch soon.',
    ];
  }

  /**
   * @param  array{name: string, business: string, email: string, phone: string, website: string, recorded_at: string}  $details
   */
  private function writeWaitlistToServiceM8(array $details): void
  {
    $companyName = $details['business'] !== '' ? $details['business'] : $details['name'];
    $badgeName = (string) config('zia.waitlist_badge_name', 'Zia waitlist');

    $badgeUuid = $this->operatorServiceM8->findBadgeUuidByName($badgeName)
      ?? $this->operatorServiceM8->createBadge($badgeName);

    if ($badgeUuid === null) {
      throw new \RuntimeException('Unable to resolve ServiceM8 waitlist badge.');
    }

    $companyUuid = $this->resolvePublicLeadCompanyUuid($details, $companyName);

    if ($companyUuid === '') {
      throw new \RuntimeException('Unable to create or find ServiceM8 company.');
    }

    if (! $this->operatorServiceM8->applyBadgesToCompany($companyUuid, [$badgeUuid])) {
      throw new \RuntimeException('Unable to apply ServiceM8 waitlist badge.');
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

  /**
   * @param  array{name: string, business: string, email: string, phone: string, website: string, recorded_at: string}  $details
   */
  private function writeWebsiteQuoteToServiceM8(array $details): void
  {
    $companyName = $details['business'] !== '' ? $details['business'] : $details['name'];
    $badgeName = (string) config('zia.website_quote_badge_name', 'Website quote');

    $badgeUuid = $this->operatorServiceM8->findBadgeUuidByName($badgeName)
      ?? $this->operatorServiceM8->createBadge($badgeName);

    if ($badgeUuid === null) {
      throw new \RuntimeException('Unable to resolve ServiceM8 website quote badge.');
    }

    $companyUuid = $this->resolvePublicLeadCompanyUuid($details, $companyName);

    if ($companyUuid === '') {
      throw new \RuntimeException('Unable to create or find ServiceM8 company.');
    }

    $description = implode("\n", [
      'Website quote request (Zia)',
      'Name: '.$details['name'],
      'Business: '.$details['business'],
      'Email: '.$details['email'],
      'Phone: '.$details['phone'],
      'Current website: '.$details['website'],
      'Date: '.$details['recorded_at'],
    ]);

    $jobUuid = $this->operatorServiceM8->createJob([
      'company_uuid' => $companyUuid,
      'status' => 'Quote',
      'job_description' => $description,
      'badges' => json_encode([$badgeUuid], JSON_THROW_ON_ERROR),
    ]);

    if ($jobUuid === null) {
      throw new \RuntimeException('Unable to create ServiceM8 job.');
    }
  }

  /**
   * @param  array{name: string, business: string, email: string, phone: string, website: string}  $details
   */
  private function resolvePublicLeadCompanyUuid(array $details, string $companyName): string
  {
    $email = strtolower(trim($details['email']));
    $existingUuid = $email !== '' ? $this->operatorServiceM8->findCompanyUuidByEmail($email) : null;
    if (is_string($existingUuid) && $existingUuid !== '') {
      return $existingUuid;
    }

    $createPayload = [
      'name' => $companyName,
      'website' => $details['website'],
    ];
    if ($email !== '') {
      $createPayload['email'] = $email;
    }

    $created = $this->operatorServiceM8->createCompany($createPayload);
    if (! is_string($created) || $created === '') {
      throw new \RuntimeException('Unable to create ServiceM8 company.');
    }

    return $created;
  }
}