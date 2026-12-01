<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * Contract for CRM integrations that expose remote metadata to wp-admin.
 */
interface Zippio_CRM_Metadata_Provider {
  /**
   * @return array<int, mixed>|false
   */
  public function get_categories();

  /**
   * @return array<int, mixed>|false
   */
  public function get_staffs();
}
