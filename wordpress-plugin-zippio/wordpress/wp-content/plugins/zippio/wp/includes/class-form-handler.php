<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

class Zippio_Form_Handler {
  public function __construct() {
    add_action('wp_ajax_zippio_submit', [$this, 'handle_form_submission']);
    add_action('wp_ajax_nopriv_zippio_submit', [$this, 'handle_form_submission']);
  }

  public function handle_form_submission() {
    check_ajax_referer('zippio_nonce', 'nonce');

    $form_id = isset($_POST['form_id']) ? absint(wp_unslash($_POST['form_id'])) : 0;
    $rate_limit = Zippio_Rate_Limiter::check(
      'submit',
      $form_id,
      Zippio_Rate_Limiter::get_client_ip()
    );
    if (!$rate_limit['allowed']) {
      wp_send_json_error(
        ['message' => $rate_limit['message'] ?? 'Too many submissions. Please try again later.'],
        429
      );
    }

    // Validate reCAPTCHA
    $google_recaptcha_settings = get_option('zippio_google_recaptcha_settings', []);
    if (zippio_setting_is_enabled($google_recaptcha_settings) && !empty($google_recaptcha_settings['secret_key'])) {
      $recaptcha_token = isset($_POST['recaptcha_token'])
        ? sanitize_text_field(wp_unslash($_POST['recaptcha_token']))
        : '';

      $verification = zippio_verify_recaptcha(
        $recaptcha_token,
        Zippio_Secrets::decrypt((string) $google_recaptcha_settings['secret_key'])
      );

      if (!$verification['success']) {
        wp_send_json_error(
          ['message' => $verification['message'] ?? 'reCAPTCHA verification failed'],
          403
        );
      }
    }

    $raw_data = isset($_POST['data']) ? wp_unslash($_POST['data']) : '';
    if (!is_string($raw_data)) {
      wp_send_json_error(['message' => 'Invalid submission data.'], 400);
    }
    $data = json_decode($raw_data, true);
    if (!is_array($data)) {
      wp_send_json_error(['message' => 'Invalid submission data.'], 400);
    }

    // Get form configuration
    $form = zippio_form_repository()->find_by_id($form_id);

    if ($form === null) {
      wp_send_json_error(['message' => 'Form not found'], 404);
    }

    $form_fields = json_decode($form['fields'], true);
    $validator = new Zippio_Form_Validator();
    $validation = $validator->validate_submission($data, is_array($form_fields) ? $form_fields : [], $_FILES);
    if (!$validation['valid']) {
      wp_send_json_error([
        'message' => $validation['message'] ?? 'Invalid form data.',
        'field_errors' => $validation['field_errors'] ?? [],
      ], 400);
    }

    $data = $validation['data'];

    $form_fields_array = is_array($form_fields) ? $form_fields : [];
    $submission_upload_dir = '';
    foreach ($form_fields_array as $field) {
      if (!empty($field['type']) && $field['type'] === 'file' && !empty($field['variable'])) {
        $submission_upload_dir = zippio_create_submission_upload_dir();
        if ($submission_upload_dir === '') {
          wp_send_json_error(['message' => 'Unable to prepare file upload storage.'], 500);
        }
        break;
      }
    }

    $file_result = zippio_collect_form_files($form_fields_array, $submission_upload_dir);
    if (!$file_result['valid']) {
      wp_send_json_error(
        ['message' => $file_result['message'] ?? 'File upload validation failed.'],
        400
      );
    }
    $data['files'] = $file_result['files'] ?? [];
    if (!empty($file_result['submission_upload_dir'])) {
      $data['submission_upload_dir'] = $file_result['submission_upload_dir'];
    }

    $form['servicem8'] = json_decode($form['servicem8'], true);
    if (!is_array($form['servicem8'])) {
      $form['servicem8'] = [];
    }

    $claim = new Zippio_Slot_Claim();
    $claim_result = $claim->evaluate($form, $data, $form_fields_array);

    if ($claim_result['outcome'] === Zippio_Slot_Claim::OUTCOME_READ_FAILED) {
      zippio_cleanup_submission_uploads($data);
      wp_send_json_error(
        ['message' => 'We couldn\'t check availability. Please try again.'],
        503,
      );
    }

    if ($claim_result['outcome'] === Zippio_Slot_Claim::OUTCOME_UNAVAILABLE) {
      zippio_cleanup_submission_uploads($data);
      if (!empty($claim_result['single_time_token']) && !empty($claim_result['time_field'])) {
        $label = (string) ($claim_result['time_label'] ?? 'Time');
        wp_send_json_error([
          'message' => 'Please correct the highlighted fields.',
          'field_errors' => [
            (string) $claim_result['time_field'] => $label.' is no longer available. Choose another time.',
          ],
        ], 400);
      }

      wp_send_json_error(['message' => 'That time is no longer available. Choose another time.'], 400);
    }

    $channels_enabled = 0;
    $any_persisted = false;
    $queued_job_ids = [];

    $diary_free_slot = $claim_result['outcome'] === Zippio_Slot_Claim::OUTCOME_FREE;

    if ($diary_free_slot) {
      $channels_enabled++;
      $queue_result = Zippio_Submission_Queue::claim_servicem8_slot_and_enqueue(
        $form_id,
        $data,
        $form,
        (string) $claim_result['staff_uuid'],
        (string) $claim_result['slot_start'],
      );

      if (!$queue_result['queued']) {
        zippio_cleanup_submission_uploads($data);
        if (!empty($claim_result['single_time_token']) && !empty($claim_result['time_field'])) {
          $label = (string) ($claim_result['time_label'] ?? 'Time');
          wp_send_json_error([
            'message' => 'Please correct the highlighted fields.',
            'field_errors' => [
              (string) $claim_result['time_field'] => $label.' is no longer available. Choose another time.',
            ],
          ], 400);
        }

        wp_send_json_error(['message' => 'That time is no longer available. Choose another time.'], 400);
      }

      $any_persisted = true;
      if (!empty($queue_result['job_id'])) {
        $queued_job_ids[] = (string) $queue_result['job_id'];
      }
    }

    // Queue customer email if enabled
    $form['customer_email'] = json_decode($form['customer_email'], true);
    if (!empty($form['customer_email']) && is_array($form['customer_email']) && isset($form['customer_email']['enabled']) && $form['customer_email']['enabled'] === true) {
      $channels_enabled++;
      $queue_result = Zippio_Submission_Queue::enqueue_email_customer($form_id, $data, $form);
      if ($queue_result['queued']) {
        $any_persisted = true;
        if (!empty($queue_result['job_id'])) {
          $queued_job_ids[] = (string) $queue_result['job_id'];
        }
      }
    }

    // Queue admin notification email if enabled
    $form['email'] = json_decode($form['email'], true);
    if (!empty($form['email']) && is_array($form['email']) && isset($form['email']['enabled']) && $form['email']['enabled'] === true) {
      $channels_enabled++;
      $queue_result = Zippio_Submission_Queue::enqueue_email_admin($form_id, $data, $form);
      if ($queue_result['queued']) {
        $any_persisted = true;
        if (!empty($queue_result['job_id'])) {
          $queued_job_ids[] = (string) $queue_result['job_id'];
        }
      }
    }

  // Queue ServiceM8 sync when enabled and license active (today's path when diary check does not apply).
    if (!$diary_free_slot) {
      $crm_handler = Zippio_License::can_use_servicem8()
        ? Zippio_CRM_Factory::create_for_form($form)
        : null;
      if ($crm_handler !== null) {
        $channels_enabled++;
        $queue_result = Zippio_Submission_Queue::enqueue_servicem8($form_id, $data, $form);
        if ($queue_result['queued']) {
          $any_persisted = true;
          if (!empty($queue_result['job_id'])) {
            $queued_job_ids[] = (string) $queue_result['job_id'];
          }
        }
      }
    }

    if ($channels_enabled === 0) {
      zippio_cleanup_submission_uploads($data);
      wp_send_json_error(['message' => 'No delivery method configured'], 422);
    }

    if ($any_persisted) {
      zippio_emit_ajax_success_response(['message' => 'Form submitted successfully!']);

      if (apply_filters('zippio_process_submission_jobs_after_response', false)) {
        if (zippio_ajax_client_connection_was_released()) {
          zippio_process_submission_jobs($queued_job_ids);
        } else {
          zippio_schedule_submission_jobs_for_async_processing($queued_job_ids);
        }
      }

      zippio_finish_ajax_request();
    }

    zippio_cleanup_submission_uploads($data);
    wp_send_json_error(['message' => 'Submission failed. Please try again.'], 500);
  }
}
