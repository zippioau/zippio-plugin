<?php

namespace App\Exceptions;

use RuntimeException;

final class ZiaDailyCapExceededException extends RuntimeException
{
  public function __construct(string $message = 'Daily Zia message limit reached. Try again tomorrow.')
  {
    parent::__construct($message);
  }
}