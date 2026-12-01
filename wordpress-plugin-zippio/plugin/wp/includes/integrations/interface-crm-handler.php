<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * Contract for CRM integrations that sync form submissions.
 */
interface Zippio_CRM_Handler {
  /**
   * Send validated submission data to the CRM.
   *
   * @param array<string, mixed> $data Normalized submission data.
   * @param array<string, mixed> $form   Form row with decoded integration config.
   */
  public function send_data(array $data, array $form): bool;
}
