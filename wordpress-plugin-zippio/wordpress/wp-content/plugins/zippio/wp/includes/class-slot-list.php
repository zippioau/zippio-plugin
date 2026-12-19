<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

class Zippio_Slot_List {
  public function __construct() {
    add_action('wp_ajax_zippio_slot_list', [$this, 'handle_request']);
    add_action('wp_ajax_nopriv_zippio_slot_list', [$this, 'handle_request']);
  }

  public function handle_request(): void {
    check_ajax_referer('zippio_nonce', 'nonce');

    if (!headers_sent()) {
      header('Cache-Control: no-store');
    }

    $form_id = isset($_POST['form_id']) ? absint(wp_unslash($_POST['form_id'])) : 0;

    $rate_limit = Zippio_Rate_Limiter::check(
      'slot_list',
      $form_id,
      Zippio_Rate_Limiter::get_client_ip(),
    );
    if (!$rate_limit['allowed']) {
      wp_send_json_error(
        ['message' => $rate_limit['message'] ?? 'Too many submissions. Please try again later.'],
        429,
      );
    }

    if ($form_id <= 0) {
      wp_send_json_error(['message' => 'Form not found'], 404);
    }

    $form = zippio_form_repository()->find_by_id($form_id);
    if ($form === null) {
      wp_send_json_error(['message' => 'Form not found'], 404);
    }

    $fields = json_decode((string) ($form['fields'] ?? ''), true);
    $fields = is_array($fields) ? $fields : [];

    $servicem8 = json_decode((string) ($form['servicem8'] ?? ''), true);
    if (!is_array($servicem8)) {
      wp_send_json_error(['message' => 'Diary list is not available for this form.'], 400);
    }

    if (zippio_servicem8_diary_list_field_variables($servicem8, $fields) === null) {
      wp_send_json_error(['message' => 'Diary list is not available for this form.'], 400);
    }

    $staff_uuid = trim((string) ($servicem8['staff_uuid'] ?? ''));
    if ($staff_uuid === '') {
      wp_send_json_error(['message' => 'Diary list is not available for this form.'], 400);
    }

    $intervals = zippio_slot_diary()->read_blocking_intervals($staff_uuid, true);
    if ($intervals === null) {
      wp_send_json_error(
        ['message' => 'We couldn\'t check availability. Please try again.'],
        503,
      );
    }

    $bounds = zippio_slot_diary_window_bounds();
    $holds = zippio_slot_hold_repository()->find_overlapping_for_staff(
      $staff_uuid,
      $bounds['window_start'],
      $bounds['window_end'],
    );
    $merged = zippio_merge_slot_holds_into_intervals($intervals, $holds);

    wp_send_json_success(['intervals' => $merged]);
  }
}