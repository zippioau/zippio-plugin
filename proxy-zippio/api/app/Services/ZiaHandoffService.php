<?php

namespace App\Services;

use App\Jobs\ProcessZiaWaitlistServiceM8Job;
use App\Jobs\ProcessZiaWebsiteQuoteServiceM8Job;
use App\Notifications\ZiaWaitlistInterestNotification;
use App\Notifications\ZiaWebsiteQuoteNotification;
use Illuminate\Support\Carbon;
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
    $recordedAt = $this->formatHandoffRecordedAt();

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

    ProcessZiaWaitlistServiceM8Job::dispatch($details)->afterResponse();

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
    $recordedAt = $this->formatHandoffRecordedAt();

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

    ProcessZiaWebsiteQuoteServiceM8Job::dispatch($details)->afterResponse();

    return [
      'message' => 'Thanks — we have recorded your quote request. Our team will be in touch soon.',
    ];
  }

  public function formatHandoffRecordedAt(?Carbon $moment = null): string
  {
    $moment ??= now();

    return $moment->format('Y-m-d H:i:s T');
  }

  /**
   * @param  array{name: string, business: string, email: string, phone: string, website: string, recorded_at: string}  $details
   */
  public function writeWaitlistToServiceM8(array $details): void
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

    $jobDescription = $this->formatHandoffJobDescription(
      'Zia receptionist waitlist registration',
      $details,
    );

    $this->createQuoteHandoffJob($companyUuid, $badgeUuid, $jobDescription, $details);
  }

  /**
   * @param  array{name: string, business: string, email: string, phone: string, website: string, recorded_at: string}  $details
   */
  public function writeWebsiteQuoteToServiceM8(array $details): void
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

    $jobDescription = $this->formatHandoffJobDescription(
      'Website quote request (Zia)',
      $details,
      websiteLabel: 'Current website',
    );

    $this->createQuoteHandoffJob($companyUuid, $badgeUuid, $jobDescription, $details);
  }

  /**
   * @param  array{name: string, business: string, email: string, phone: string, website: string, recorded_at: string}  $details
   */
  private function createQuoteHandoffJob(
    string $companyUuid,
    string $badgeUuid,
    string $jobDescription,
    array $details,
  ): void {
    $jobUuid = $this->operatorServiceM8->createJob([
      'company_uuid' => $companyUuid,
      'status' => 'Quote',
      'job_description' => $jobDescription,
      'badges' => json_encode([$badgeUuid], JSON_THROW_ON_ERROR),
    ]);

    if ($jobUuid === null) {
      throw new \RuntimeException('Unable to create ServiceM8 job.');
    }

    if (! $this->operatorServiceM8->createJobContact($jobUuid, $this->handoffJobContactFields($details))) {
      throw new \RuntimeException(
        'Unable to create ServiceM8 job contact. Reconnect the Zia operator ServiceM8 connection in proxy settings if contact scopes were recently added.',
      );
    }
  }

  /**
   * @param  array{name: string, business: string, email: string, phone: string, website: string, recorded_at: string}  $details
   * @return array{first?: string, last?: string, email?: string, mobile?: string, type: string}
   */
  private function handoffJobContactFields(array $details): array
  {
    [$first, $last] = $this->splitHandoffPersonName((string) ($details['name'] ?? ''));
    $mobile = trim((string) ($details['phone'] ?? ''));
    $email = trim((string) ($details['email'] ?? ''));

    $fields = ['type' => 'JOB'];
    if ($first !== '') {
      $fields['first'] = $first;
    }
    if ($last !== '') {
      $fields['last'] = $last;
    }
    if ($email !== '') {
      $fields['email'] = $email;
    }
    if ($mobile !== '') {
      $fields['mobile'] = $mobile;
    }

    return $fields;
  }

  /**
   * Job description for handoff leads (contact name/email/phone live on the job contact).
   *
   * @param  array{name: string, business: string, email: string, phone: string, website: string, recorded_at: string}  $details
   */
  private function formatHandoffJobDescription(
    string $headline,
    array $details,
    string $websiteLabel = 'Website',
  ): string {
    $lines = [$headline];

    $business = trim((string) ($details['business'] ?? ''));
    if ($business !== '') {
      $lines[] = 'Business: '.$business;
    }

    $website = trim((string) ($details['website'] ?? ''));
    if ($website !== '') {
      $lines[] = $websiteLabel.': '.$website;
    }

    $recordedAt = trim((string) ($details['recorded_at'] ?? ''));
    if ($recordedAt !== '') {
      $lines[] = 'Date: '.$recordedAt;
    }

    return implode("\n", $lines);
  }

  /**
   * @return array{0: string, 1: string}
   */
  private function splitHandoffPersonName(string $name): array
  {
    $name = trim($name);
    if ($name === '') {
      return ['', ''];
    }

    $parts = preg_split('/\s+/', $name, 2);
    $first = is_string($parts[0] ?? null) ? $parts[0] : '';
    $last = is_string($parts[1] ?? null) ? $parts[1] : '';

    return [$first, $last];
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