<?php

namespace App\Services;

use App\Exceptions\ZiaDailyCapExceededException;
use App\Models\ZiaChatLog;
use App\Models\ZiaSetting;

class ZiaMessageCapService
{
  public const BUCKET_PLUGIN_SETUP = 'plugin_setup';

  public const BUCKET_PLUGIN_POST_SETUP = 'plugin_post_setup';

  public const BUCKET_WEBSITE_VISITOR = 'website_visitor';

  public function assertWebsiteVisitorDailyCap(string $visitorId, ZiaSetting $settings): void
  {
    $limit = $settings->website_daily_cap;

    if ($limit < 1) {
      throw new ZiaDailyCapExceededException();
    }

    $count = $this->countVisitorToday($visitorId, self::BUCKET_WEBSITE_VISITOR);

    if ($count >= $limit) {
      throw new ZiaDailyCapExceededException();
    }
  }

  public function assertPluginDailyCap(int $installId, string $capMode, ZiaSetting $settings): void
  {
    $bucket = $capMode === 'post_setup'
      ? self::BUCKET_PLUGIN_POST_SETUP
      : self::BUCKET_PLUGIN_SETUP;

    $limit = $capMode === 'post_setup'
      ? $settings->plugin_post_setup_daily_cap
      : $settings->plugin_setup_daily_cap;

    if ($limit < 1) {
      throw new ZiaDailyCapExceededException();
    }

    $count = $this->countToday($installId, $bucket);

    if ($count >= $limit) {
      throw new ZiaDailyCapExceededException();
    }
  }

  public function countToday(int $installId, string $bucket): int
  {
    return ZiaChatLog::query()
      ->where('install_id', $installId)
      ->where('cap_bucket', $bucket)
      ->whereDate('created_at', today())
      ->count();
  }

  public function countVisitorToday(string $visitorId, string $bucket): int
  {
    return ZiaChatLog::query()
      ->where('visitor_id', $visitorId)
      ->where('cap_bucket', $bucket)
      ->whereDate('created_at', today())
      ->count();
  }
}