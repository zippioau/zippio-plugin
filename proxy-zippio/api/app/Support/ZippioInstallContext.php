<?php

namespace App\Support;

final readonly class ZippioInstallContext
{
  public function __construct(
    public int $installId,
    public int $productId,
    public string $siteUrl,
  ) {}
}
