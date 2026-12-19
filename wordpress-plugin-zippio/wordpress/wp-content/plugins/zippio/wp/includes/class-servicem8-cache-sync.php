<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

class Zippio_ServiceM8_Cache_Sync {
  public static function sync_missing_metadata(): void {
    if (!Zippio_License::can_use_servicem8()) {
      return;
    }

    $metadata_provider = Zippio_CRM_Factory::create_metadata_provider('servicem8');
    if ($metadata_provider === null) {
      return;
    }

    $cache_repository = zippio_servicem8_cache_repository();

    if ($cache_repository->get_staffs_display() === []) {
      $staffs = $metadata_provider->get_staffs();
      if (is_array($staffs)) {
        $cache_repository->sync_staffs($staffs);
      }
    }

    if ($cache_repository->get_categories_display() === []) {
      $categories = $metadata_provider->get_categories();
      if (is_array($categories)) {
        $cache_repository->sync_categories($categories);
      }
    }
  }
}
