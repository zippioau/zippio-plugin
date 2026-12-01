<?php

declare(strict_types=1);

namespace Zippio\Tests\Support;

/**
 * Test double that records CRM handler invocations.
 */
final class Crm_Handler_Spy implements \Zippio_CRM_Handler {
  public int $send_data_calls = 0;

  /** @var array<string, mixed>|null */
  public ?array $last_data = null;

  /** @var array<string, mixed>|null */
  public ?array $last_form = null;

  public function __construct(private bool $return_value = true) {}

  public function send_data(array $data, array $form): bool {
    $this->send_data_calls++;
    $this->last_data = $data;
    $this->last_form = $form;

    return $this->return_value;
  }
}
