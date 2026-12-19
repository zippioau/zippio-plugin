<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

class Zippio_ServiceM8_Admin_Ajax {
  public function __construct() {
    add_action('wp_ajax_zippio_servicem8_load_job_staffs', [$this, 'load_job_staffs']);
    add_action('wp_ajax_zippio_servicem8_load_job_categories', [$this, 'load_job_categories']);
  }

  public function load_job_staffs(): void {
    $this->handle_load(
      'zippio_servicem8_load_job_staffs',
      static fn(Zippio_CRM_Metadata_Provider $provider) => $provider->get_staffs(),
      static function (Zippio_ServiceM8_Cache_Repository $repository, array $items): void {
        $repository->sync_staffs($items);
      },
      static fn(Zippio_ServiceM8_Cache_Repository $repository): array => $repository->get_staffs_for_select(),
      'Failed to load staffs from ServiceM8',
      'Invalid staffs response from ServiceM8',
      'servicem8_load_staffs'
    );
  }

  public function load_job_categories(): void {
    $this->handle_load(
      'zippio_servicem8_load_job_categories',
      static fn(Zippio_CRM_Metadata_Provider $provider) => $provider->get_categories(),
      static function (Zippio_ServiceM8_Cache_Repository $repository, array $items): void {
        $repository->sync_categories($items);
      },
      static fn(Zippio_ServiceM8_Cache_Repository $repository): array => $repository->get_categories_for_select(),
      'Failed to load categories from ServiceM8',
      'Invalid categories response from ServiceM8',
      'servicem8_load_categories'
    );
  }

  /**
   * @param callable(Zippio_CRM_Metadata_Provider): (array<int, mixed>|false) $fetch
   * @param callable(Zippio_ServiceM8_Cache_Repository, array<int, mixed>): void $sync
   * @param callable(Zippio_ServiceM8_Cache_Repository): array<int, mixed> $read
   */
  private function handle_load(
    string $nonce_action,
    callable $fetch,
    callable $sync,
    callable $read,
    string $fetch_error_message,
    string $invalid_error_message,
    string $error_context
  ): void {
    if (!current_user_can('manage_options')) {
      wp_send_json_error(['message' => 'Unauthorized'], 403);
    }

    $nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
    if (!wp_verify_nonce($nonce, $nonce_action)) {
      wp_send_json_error(['message' => 'Security check failed'], 403);
    }

    if (!Zippio_License::can_use_servicem8()) {
      wp_send_json_error(
        ['message' => __('ServiceM8 requires an active subscription on this domain.', 'zippio')],
        403
      );
    }

    try {
      $metadata_provider = Zippio_CRM_Factory::create_metadata_provider('servicem8');
      if ($metadata_provider === null) {
        wp_send_json_error(['message' => 'ServiceM8 is not available'], 403);
      }

      $items = $fetch($metadata_provider);

      if ($items === false) {
        wp_send_json_error(
          ['message' => zippio_servicem8_ajax_error_message($error_context)],
          502
        );
      }

      if (!is_array($items)) {
        wp_send_json_error(['message' => $invalid_error_message], 502);
      }

      $cache_repository = zippio_servicem8_cache_repository();
      $sync($cache_repository, $items);

      wp_send_json_success($read($cache_repository));
    } catch (Exception $err) {
      zippio_send_ajax_error(
        $error_context,
        $err,
        null,
        ['message' => zippio_user_error_message($error_context)]
      );
    }
  }
}
