<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * ServiceM8 Handler Class
 * API documentation: https://developer.servicem8.com/reference
 */
class Zippio_ServiceM8_Handler implements Zippio_CRM_Handler, Zippio_CRM_Metadata_Provider {
  private Zippio_ServiceM8_Api_Client $client;

  public function __construct(?Zippio_ServiceM8_Api_Client $client = null) {
    $this->client = $client ?? Zippio_CRM_Factory::create_servicem8_client();
  }

  public function send_data(array $data, array $form): bool {
    return (new Zippio_ServiceM8_Sync($this->client))->sync($data, $form);
  }

  public function get_categories() {
    return $this->client->get_categories();
  }

  public function get_staffs() {
    return $this->client->get_staffs();
  }
}
