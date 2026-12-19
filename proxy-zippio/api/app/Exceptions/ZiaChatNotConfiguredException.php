<?php

namespace App\Exceptions;

use RuntimeException;

final class ZiaChatNotConfiguredException extends RuntimeException
{
  public function __construct()
  {
    parent::__construct('Claude API is not configured. Add an API key in Zia settings on the proxy.');
  }
}