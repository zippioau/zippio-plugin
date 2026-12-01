<?php

namespace App\Services;

use App\Support\ZippioInstallContext;

final readonly class ZippioInstallAuthResult
{
  public function __construct(
    public bool $ok,
    public ?ZippioInstallContext $context = null,
    public ?ZippioInstallAuthFailure $failure = null,
  ) {}

  public static function success(ZippioInstallContext $context): self
  {
    return new self(ok: true, context: $context);
  }

  public static function failure(ZippioInstallAuthFailure $failure): self
  {
    return new self(ok: false, failure: $failure);
  }
}
