<?php

namespace App\Services;

use App\Models\ServiceM8Setting;
use App\Support\ServiceM8SensitiveDataRedactor;
use RuntimeException;

class ServiceM8OAuthGuard
{
  public function __construct(
    private readonly ServiceM8SensitiveDataRedactor $redactor,
  ) {}

  public function isEnabled(): bool
  {
    return ServiceM8Setting::current()->oauth_enabled;
  }

  public function assertEnabled(): void
  {
    if (! $this->isEnabled()) {
      throw new RuntimeException('ServiceM8 OAuth is disabled.');
    }
  }

  /**
   * @param  array<string, mixed>  $context
   * @return array<string, mixed>
   */
  public function redactLogContext(array $context): array
  {
    $redacted = $this->redactor->redact($context);

    return is_array($redacted) ? $redacted : $context;
  }
}
