<?php

namespace App\Services;

class ServiceM8OAuthConnectSignatureValidator
{
  public function __construct(
    private readonly ZippioInstallAuthService $installAuth,
  ) {}

  /**
   * @param  array<string, mixed>  $query
   */
  public function validateConnect(array $query): ServiceM8OAuthConnectValidationResult
  {
    $result = $this->installAuth->validateConnectQuery($query);

    return new ServiceM8OAuthConnectValidationResult(
      valid: $result->ok,
      installId: $result->context?->installId,
    );
  }
}
