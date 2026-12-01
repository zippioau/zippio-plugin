<?php

namespace App\Services;

final readonly class ServiceM8OAuthConnectValidationResult
{
  public function __construct(
    public bool $valid,
    public ?int $installId = null,
  ) {}
}
