<?php

namespace App\Services;

enum ZippioInstallAuthFailure: string
{
  case Unauthorized = 'unauthorized';
  case Expired = 'expired';
  case LicenseRequired = 'license_required';
  case SiteMismatch = 'site_mismatch';
}
