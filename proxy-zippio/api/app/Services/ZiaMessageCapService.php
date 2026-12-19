<?php

namespace App\Services;

use App\Exceptions\ZiaDailyCapExceededException;
use App\Models\ZiaChatLog;
use App\Models\ZiaSetting;
use Illuminate\Support\Facades\Cache;

class ZiaMessageCapService
{
  public const BUCKET_PLUGIN_SETUP = 'plugin_setup';

  public const BUCKET_PLUGIN_POST_SETUP = 'plugin_post_setup';

  public const BUCKET_WEBSITE_VISITOR = 'website_visitor';

  public const BUCKET_WEBSITE_IP = 'website_ip';

  public function reserveWebsiteVisitorDailyCap(string $visitorId, ZiaSetting $settings): void
  {
    $this->reserveDailySlot('visitor', $visitorId, (int) $settings->website_daily_cap);
  }

  public function releaseWebsiteVisitorDailyCap(string $visitorId): void
  {
    $this->releaseDailySlot('visitor', $visitorId);
  }

  public function reserveWebsiteIpDailyCap(string $ipAddress): void
  {
    $limit = (int) config('zia.website_ip_daily_cap', 60);
    $this->reserveDailySlot('ip', $ipAddress, $limit);
  }

  public function releaseWebsiteIpDailyCap(string $ipAddress): void
  {
    $this->releaseDailySlot('ip', $ipAddress);
  }

  public function assertWebsiteVisitorDailyCap(string $visitorId, ZiaSetting $settings): void
  {
    $this->reserveWebsiteVisitorDailyCap($visitorId, $settings);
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

  private function reserveDailySlot(string $kind, string $identity, int $limit): void
  {
    if ($limit < 1 || $identity === '') {
      throw new ZiaDailyCapExceededException();
    }

    $cacheKey = $this->dailyReservationCacheKey($kind, $identity);
    $count = (int) Cache::get($cacheKey, 0);

    if ($count >= $limit) {
      throw new ZiaDailyCapExceededException();
    }

    Cache::put($cacheKey, $count + 1, now()->endOfDay());
  }

  private function releaseDailySlot(string $kind, string $identity): void
  {
    if ($identity === '') {
      return;
    }

    $cacheKey = $this->dailyReservationCacheKey($kind, $identity);
    $count = (int) Cache::get($cacheKey, 0);

    if ($count > 0) {
      Cache::put($cacheKey, $count - 1, now()->endOfDay());
    }
  }

  private function dailyReservationCacheKey(string $kind, string $identity): string
  {
    return 'zia_cap_reserve:'.$kind.':'.hash('sha256', $identity).':'.today()->toDateString();
  }
}