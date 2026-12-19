<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * Non-blocking HTTP dispatcher for async submission job processing.
 */
class Zippio_Submission_Dispatcher {
  private const PROCESS_ACTION = 'zippio_process_submission';

  /** Connection timeout (seconds) for non-blocking loopback; does not wait for response body. */
  private const LOOPBACK_CONNECT_TIMEOUT = 2;

  public static function dispatch(string $job_id, int $created_at): void {
    $url = apply_filters(
      'zippio_submission_dispatch_url',
      admin_url('admin-ajax.php'),
      $job_id,
      $created_at,
    );
    $loopback = zippio_submission_loopback_request($url);
    $request_headers = $loopback['headers'];

    $response = wp_remote_post($loopback['url'], [
      'blocking' => false,
      'timeout' => self::LOOPBACK_CONNECT_TIMEOUT,
      'sslverify' => apply_filters('https_local_ssl_verify', false),
      'headers' => $request_headers,
      'body' => [
        'action' => self::PROCESS_ACTION,
        'job_id' => $job_id,
        'token' => zippio_submission_async_token($job_id, $created_at),
      ],
    ]);

    if (is_wp_error($response)) {
      zippio_log_error(
        'submission_dispatch',
        'Loopback dispatch failed for job '.$job_id.': '.$response->get_error_message(),
      );
    }
  }
}
