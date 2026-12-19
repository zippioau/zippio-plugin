<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * Contract for outbound delivery channels (email, etc.).
 */
interface Zippio_Delivery_Channel {
  /**
   * Deliver validated submission data through the channel.
   *
   * @param array<string, mixed> $data Normalized submission data.
   * @param array<string, mixed> $form   Form row with decoded integration config.
   */
  public function send_data(array $data, array $form): bool;
}
