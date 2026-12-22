<?php

declare(strict_types=1);

/**
 * Minimal WordPress function stubs for pure unit tests (no full WP bootstrap).
 */

if (!defined('UPLOAD_ERR_OK')) {
  define('UPLOAD_ERR_OK', 0);
}

if (!defined('UPLOAD_ERR_NO_FILE')) {
  define('UPLOAD_ERR_NO_FILE', 4);
}

if (!defined('WP_DEBUG')) {
  define('WP_DEBUG', false);
}

if (!defined('HOUR_IN_SECONDS')) {
  define('HOUR_IN_SECONDS', 3600);
}

if (!defined('DAY_IN_SECONDS')) {
  define('DAY_IN_SECONDS', 86400);
}

if (!defined('MINUTE_IN_SECONDS')) {
  define('MINUTE_IN_SECONDS', 60);
}

if (!defined('ARRAY_A')) {
  define('ARRAY_A', 'ARRAY_A');
}

if (!defined('OBJECT')) {
  define('OBJECT', 'OBJECT');
}

class WP_Error {
  private string $code;

  private string $message;

  public function __construct(string $code = '', string $message = '') {
    $this->code = $code;
    $this->message = $message;
  }

  public function get_error_code(): string {
    return $this->code;
  }

  public function get_error_message(): string {
    return $this->message;
  }
}

function is_wp_error(mixed $thing): bool {
  return $thing instanceof WP_Error;
}

/** @var array<string, array<int, callable>> */
$GLOBALS['zippio_test_filters'] = [];

function zippio_test_reset_filters(): void {
  $GLOBALS['zippio_test_filters'] = [];
}

function add_filter(string $hook, callable $callback, int $priority = 10, int $accepted_args = 1): bool {
  $GLOBALS['zippio_test_filters'][$hook][$priority][] = $callback;

  return true;
}

function apply_filters(string $hook, mixed $value, mixed ...$args): mixed {
  if (!isset($GLOBALS['zippio_test_filters'][$hook])) {
    return $value;
  }

  $callbacks = $GLOBALS['zippio_test_filters'][$hook];
  ksort($callbacks);

  foreach ($callbacks as $priority_callbacks) {
    foreach ($priority_callbacks as $callback) {
      $value = $callback($value, ...$args);
    }
  }

  return $value;
}

function get_bloginfo(string $show = '', string $filter = 'raw'): string {
  if ($show === 'version') {
    return '6.7.2';
  }

  return '';
}

function get_option(string $option, mixed $default = false): mixed {
  if (isset($GLOBALS['zippio_test_options'][$option])) {
    return $GLOBALS['zippio_test_options'][$option];
  }

  return $default;
}

function maybe_serialize(mixed $data): mixed {
  if (is_array($data) || is_object($data)) {
    return serialize($data);
  }

  return $data;
}

function maybe_unserialize(mixed $data): mixed {
  if (!is_string($data)) {
    return $data;
  }

  $unserialized = @unserialize($data);
  if ($data === 'b:0;' || $unserialized !== false || $data === 'N;') {
    return $unserialized;
  }

  return $data;
}

function update_option(string $option, mixed $value, ?bool $autoload = null): bool {
  $GLOBALS['zippio_test_options'][$option] = $value;

  return true;
}

function add_option(string $option, mixed $value, string $deprecated = '', mixed $autoload = null): bool {
  if (isset($GLOBALS['zippio_test_options'][$option])) {
    return false;
  }

  $GLOBALS['zippio_test_options'][$option] = $value;

  return true;
}

function delete_option(string $option): bool {
  unset($GLOBALS['zippio_test_options'][$option]);

  return true;
}

function zippio_test_reset_options(): void {
  $GLOBALS['zippio_test_options'] = [];
}

function zippio_test_set_option(string $option, mixed $value): void {
  $GLOBALS['zippio_test_options'][$option] = $value;
}

/** @var list<array{option_group: string, option_name: string, args: array<string, mixed>}> */
$GLOBALS['zippio_test_registered_settings'] = [];

function zippio_test_reset_registered_settings(): void {
  $GLOBALS['zippio_test_registered_settings'] = [];
}

/**
 * @return list<array{option_group: string, option_name: string, args: array<string, mixed>}>
 */
function zippio_test_get_registered_settings(): array {
  return $GLOBALS['zippio_test_registered_settings'] ?? [];
}

function register_setting(string $option_group, string $option_name, array $args = []): void {
  $GLOBALS['zippio_test_registered_settings'][] = [
    'option_group' => $option_group,
    'option_name' => $option_name,
    'args' => $args,
  ];
}

/** @var list<array{setting: string, code: string, message: string, type: string}> */
$GLOBALS['zippio_test_settings_errors'] = [];

function zippio_test_reset_settings_errors(): void {
  $GLOBALS['zippio_test_settings_errors'] = [];
}

/**
 * @return list<array{setting: string, code: string, message: string, type: string}>
 */
function zippio_test_get_settings_errors(): array {
  return $GLOBALS['zippio_test_settings_errors'] ?? [];
}

function add_settings_error(string $setting, string $code, string $message, string $type = 'error'): void {
  $GLOBALS['zippio_test_settings_errors'][] = [
    'setting' => $setting,
    'code' => $code,
    'message' => $message,
    'type' => $type,
  ];
}

/**
 * @return list<array{setting: string, code: string, message: string, type: string}>
 */
function get_settings_errors(string $setting = ''): array {
  $errors = $GLOBALS['zippio_test_settings_errors'] ?? [];
  if ($setting === '') {
    return $errors;
  }

  return array_values(array_filter(
    $errors,
    static fn(array $error): bool => ($error['setting'] ?? '') === $setting,
  ));
}

function wp_remote_post(string $url, array $args = []): array|WP_Error {
  $request = [
    'url' => $url,
    'args' => $args,
  ];
  $GLOBALS['zippio_test_last_remote_post'] = $request;
  $GLOBALS['zippio_test_remote_post_calls'][] = $request;

  if (isset($GLOBALS['zippio_test_remote_post_error'])) {
    return $GLOBALS['zippio_test_remote_post_error'];
  }

  $body = $GLOBALS['zippio_test_remote_post_response'] ?? ['success' => false];
  $status_code = (int) ($GLOBALS['zippio_test_remote_post_status_code'] ?? 200);

  return [
    'body' => wp_json_encode($body),
    'response' => ['code' => $status_code],
  ];
}

/**
 * @return array{url: string, args: array<string, mixed>}|null
 */
function zippio_test_get_last_remote_post(): ?array {
  $request = $GLOBALS['zippio_test_last_remote_post'] ?? null;

  return is_array($request) ? $request : null;
}

/**
 * @return list<array{url: string, args: array<string, mixed>}>
 */
function zippio_test_get_remote_post_calls(): array {
  return $GLOBALS['zippio_test_remote_post_calls'] ?? [];
}

function zippio_test_set_remote_post_response(array $response): void {
  $GLOBALS['zippio_test_remote_post_response'] = $response;
}

function zippio_test_set_remote_post_status_code(int $code): void {
  $GLOBALS['zippio_test_remote_post_status_code'] = $code;
}

function zippio_test_reset_remote_post(): void {
  unset(
    $GLOBALS['zippio_test_last_remote_post'],
    $GLOBALS['zippio_test_remote_post_calls'],
    $GLOBALS['zippio_test_remote_post_response'],
    $GLOBALS['zippio_test_remote_post_error'],
    $GLOBALS['zippio_test_remote_post_status_code'],
  );
}

function zippio_test_set_remote_post_error(WP_Error $error): void {
  $GLOBALS['zippio_test_remote_post_error'] = $error;
}

function wp_remote_request(string $url, array $args = []): array|WP_Error {
  $GLOBALS['zippio_test_last_remote_request'] = [
    'url' => $url,
    'args' => $args,
  ];

  $stub = $GLOBALS['zippio_test_remote_request_response'] ?? null;
  if ($stub instanceof WP_Error) {
    return $stub;
  }

  if (is_array($stub)) {
    return $stub;
  }

  return [
    'body' => '',
    'response' => ['code' => 200],
    'headers' => [],
  ];
}

/**
 * @return array{url: string, args: array<string, mixed>}|null
 */
function zippio_test_get_last_remote_request(): ?array {
  $request = $GLOBALS['zippio_test_last_remote_request'] ?? null;

  return is_array($request) ? $request : null;
}

function zippio_test_set_remote_request_response(array|WP_Error $response): void {
  $GLOBALS['zippio_test_remote_request_response'] = $response;
}

function zippio_test_reset_remote_request(): void {
  unset($GLOBALS['zippio_test_last_remote_request'], $GLOBALS['zippio_test_remote_request_response']);
}

function wp_remote_retrieve_body(array $response): string {
  return isset($response['body']) && is_string($response['body']) ? $response['body'] : '';
}

function wp_remote_retrieve_response_code(array $response): int {
  if (isset($response['response']['code'])) {
    return (int) $response['response']['code'];
  }

  return 0;
}

function wp_remote_retrieve_header(array $response, string $header): string|array {
  $headers = $response['headers'] ?? null;
  if (!is_array($headers)) {
    return '';
  }

  $normalized = strtolower($header);
  foreach ($headers as $key => $value) {
    if (strtolower((string) $key) === $normalized) {
      return $value;
    }
  }

  return '';
}

function wp_json_encode(mixed $data, int $options = 0, int $depth = 512): ?string {
  if ($options === 0) {
    $options = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
  }

  $json = json_encode($data, $options, $depth);

  return $json === false ? null : $json;
}

function wp_send_json_error(mixed $data = null, int $status_code = null): void {
  $GLOBALS['zippio_test_last_json_response'] = [
    'success' => false,
    'data' => $data,
    'status_code' => $status_code,
  ];
  throw new RuntimeException('wp_send_json_error called in unit test');
}

function wp_send_json_success(mixed $data = null, int $status_code = null): void {
  $GLOBALS['zippio_test_last_json_response'] = [
    'success' => true,
    'data' => $data,
    'status_code' => $status_code,
  ];
  throw new RuntimeException('wp_send_json_success called in unit test');
}

function zippio_test_reset_json_responses(): void {
  unset(
    $GLOBALS['zippio_test_last_json_response'],
    $GLOBALS['zippio_test_ajax_client_released'],
    $GLOBALS['zippio_ajax_client_connection_released'],
  );
}

function zippio_test_set_ajax_client_connection_released(bool $released): void {
  $GLOBALS['zippio_test_ajax_client_released'] = $released;
}

/**
 * @return array{success: bool, data: mixed, status_code: int|null}|null
 */
function zippio_test_get_last_json_response(): ?array {
  $response = $GLOBALS['zippio_test_last_json_response'] ?? null;

  return is_array($response) ? $response : null;
}

function current_user_can(string $capability): bool {
  if (
    isset($GLOBALS['zippio_test_user_capabilities'])
    && is_array($GLOBALS['zippio_test_user_capabilities'])
    && array_key_exists($capability, $GLOBALS['zippio_test_user_capabilities'])
  ) {
    return (bool) $GLOBALS['zippio_test_user_capabilities'][$capability];
  }

  return (bool) ($GLOBALS['zippio_test_current_user_can'] ?? true);
}

function zippio_test_set_user_capability(string $capability, bool $allowed): void {
  if (!isset($GLOBALS['zippio_test_user_capabilities']) || !is_array($GLOBALS['zippio_test_user_capabilities'])) {
    $GLOBALS['zippio_test_user_capabilities'] = [];
  }

  $GLOBALS['zippio_test_user_capabilities'][$capability] = $allowed;
}

function zippio_test_reset_user_capabilities(): void {
  unset($GLOBALS['zippio_test_user_capabilities']);
}

function get_current_user_id(): int {
  return (int) ($GLOBALS['zippio_test_current_user_id'] ?? 1);
}

function add_query_arg(string|array $key, string|int|bool|null $value = false, string $url = ''): string {
  if (is_array($key)) {
    if ($url === '' && is_string($value) && $value !== '') {
      $url = $value;
    }

    $query = http_build_query($key);
    $separator = str_contains($url, '?') ? '&' : '?';

    return $url.$separator.$query;
  }

  $separator = str_contains($url, '?') ? '&' : '?';

  return $url.$separator.rawurlencode((string) $key).'='.rawurlencode((string) $value);
}

function wp_redirect(string $location, int $status = 302): void {
  throw new RuntimeException('wp_redirect called in unit test: '.$location);
}

function wp_safe_redirect(string $location, int $status = 302, string $x_redirect_by = 'WordPress'): void {
  wp_redirect($location, $status);
}

function wp_verify_nonce(string $nonce, string $action): bool {
  return (bool) ($GLOBALS['zippio_test_verify_nonce'] ?? true);
}

function wp_die(string $message = '', string $title = '', array|string $args = []): void {
  if (is_array($args) && isset($args['response'])) {
    $GLOBALS['zippio_test_last_wp_die'] = [
      'message' => $message,
      'response' => $args['response'],
    ];
  }

  throw new RuntimeException('wp_die called in unit test: '.$message);
}

function zippio_test_reset_wp_die(): void {
  unset($GLOBALS['zippio_test_last_wp_die']);
}

/**
 * @return array{message: string, response: int}|null
 */
function zippio_test_get_last_wp_die(): ?array {
  $response = $GLOBALS['zippio_test_last_wp_die'] ?? null;

  return is_array($response) ? $response : null;
}

function __($text, $domain = 'default'): string {
  return $text;
}

function untrailingslashit(string $value): string {
  return rtrim($value, '/');
}

if (!function_exists('zippio_install_url')) {
  function zippio_install_url(): string {
    return 'https://example.com/contact/';
  }
}

function _n(string $single, string $plural, int $number, string $domain = 'default'): string {
  return $number === 1 ? $single : $plural;
}

function esc_attr(string $text): string {
  return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function esc_attr__(string $text, string $domain = 'default'): string {
  return esc_attr(__($text, $domain));
}

function esc_html(string $text): string {
  return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function esc_textarea(string $text): string {
  return htmlspecialchars($text, ENT_COMPAT, 'UTF-8');
}

function esc_html__(string $text, string $domain = 'default'): string {
  return esc_html($text);
}

function esc_html_e(string $text, string $domain = 'default'): void {
  echo esc_html($text);
}

function esc_attr_e(string $text, string $domain = 'default'): void {
  echo esc_attr($text);
}

/**
 * @param mixed $selected
 * @param mixed $current
 */
function selected($selected, $current = true, bool $display = true): string {
  $result = '';

  if ((string) $selected === (string) $current) {
    $result = ' selected="selected"';
  }

  if ($display) {
    echo $result;
  }

  return $result;
}

/**
 * @param mixed $checked
 * @param mixed $current
 */
function checked($checked, $current = true, bool $display = true): string {
  $result = '';

  if ((string) $checked === (string) $current) {
    $result = ' checked="checked"';
  }

  if ($display) {
    echo $result;
  }

  return $result;
}

function esc_url(string $url): string {
  return $url;
}

function sanitize_key(string $key): string {
  $key = strtolower($key);
  $key = preg_replace('/[^a-z0-9_\-]/', '', $key) ?? '';

  return $key;
}

function sanitize_title(string $title, string $fallback_title = '', string $context = 'save'): string {
  $slug = strtolower(trim($title));
  $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
  $slug = trim($slug, '-');

  return $slug !== '' ? $slug : 'page';
}

function sanitize_text_field(string $str): string {
  $str = wp_check_invalid_utf8($str);
  $str = wp_strip_all_tags($str);
  $str = preg_replace('/[\r\n\t ]+/', ' ', $str) ?? $str;

  return trim($str);
}

function sanitize_textarea_field(string $str): string {
  $str = wp_check_invalid_utf8($str);
  $str = wp_strip_all_tags($str);

  return trim($str);
}

function sanitize_email(string $email): string {
  $email = trim($email);
  if (preg_match('/[\r\n]/', $email)) {
    return '';
  }
  if (is_email($email)) {
    return $email;
  }

  // WordPress strips disallowed characters, then re-validates.
  $stripped = preg_replace('/[^a-zA-Z0-9@._+-]/', '', $email) ?? '';
  if ($stripped !== '' && is_email($stripped)) {
    return $stripped;
  }

  return '';
}

function sanitize_hex_color(string $color): ?string {
  $color = trim($color);

  if (preg_match('|^#([A-Fa-f0-9]{3}){1,2}$|', $color) === 1) {
    return $color;
  }

  return null;
}

function sanitize_file_name(string $filename): string {
  $filename = wp_strip_all_tags($filename);
  $filename = preg_replace('/[^a-zA-Z0-9._\-]/', '', $filename) ?? '';

  return $filename;
}

function wp_strip_all_tags(string $text, bool $remove_breaks = false): string {
  $text = strip_tags($text);

  if ($remove_breaks) {
    $text = preg_replace('/[\r\n\t ]+/', ' ', $text) ?? $text;
  }

  return $text;
}

function wp_check_invalid_utf8(string $text, bool $strip = false): string {
  if ($strip) {
    return iconv('UTF-8', 'UTF-8//IGNORE', $text) ?: '';
  }

  return $text;
}

function wp_kses_post(string $data): string {
  return wp_strip_all_tags($data);
}

function is_email(string $email): bool {
  return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function absint(mixed $maybeint): int {
  return abs((int) $maybeint);
}

function rest_sanitize_boolean(mixed $value): bool {
  if (is_bool($value)) {
    return $value;
  }

  if (is_int($value) || is_float($value)) {
    return (bool) $value;
  }

  if (is_string($value)) {
    $normalized = strtolower(trim($value));

    if (in_array($normalized, ['1', 'true', 'yes', 'on'], true)) {
      return true;
    }

    if (in_array($normalized, ['0', 'false', 'no', 'off', ''], true)) {
      return false;
    }
  }

  return (bool) $value;
}

function wp_unslash(mixed $value): mixed {
  if (is_string($value)) {
    return stripslashes($value);
  }

  return $value;
}

/**
 * @param callable $callback
 */
function map_deep(mixed $value, callable $callback): mixed {
  if (is_array($value)) {
    foreach ($value as $key => $item) {
      $value[$key] = map_deep($item, $callback);
    }

    return $value;
  }

  return $callback($value);
}

function wp_salt(string $scheme = 'auth'): string {
  return 'zippio-test-salt-'.$scheme;
}

function wp_hash(string $data, string $scheme = 'auth'): string {
  return hash_hmac('md5', $data, wp_salt($scheme));
}

function size_format(int $bytes): string {
  if ($bytes >= 1048576) {
    return round($bytes / 1048576, 2).' MB';
  }

  if ($bytes >= 1024) {
    return round($bytes / 1024, 2).' KB';
  }

  return $bytes.' B';
}

function trailingslashit(string $string): string {
  return rtrim($string, '/').'/';
}

function wp_upload_dir(): array {
  return [
    'basedir' => sys_get_temp_dir(),
    'baseurl' => 'http://localhost/uploads',
    'error' => false,
  ];
}

function wp_mkdir_p(string $target): bool {
  if (is_dir($target)) {
    return true;
  }

  return mkdir($target, 0777, true);
}

function wp_unique_filename(string $dir, string $filename): string {
  return $filename;
}

function wp_delete_file(string $file): bool {
  if (is_file($file)) {
    return unlink($file);
  }

  return false;
}

/** @var array<string, array{value: mixed, expires: int}> */
$GLOBALS['zippio_test_transients'] = [];

function zippio_test_reset_transients(): void {
  $GLOBALS['zippio_test_transients'] = [];
}

function get_transient(string $transient): mixed {
  if (!isset($GLOBALS['zippio_test_transients'][$transient])) {
    return false;
  }

  $entry = $GLOBALS['zippio_test_transients'][$transient];
  if ($entry['expires'] !== 0 && $entry['expires'] < time()) {
    unset($GLOBALS['zippio_test_transients'][$transient]);

    return false;
  }

  return $entry['value'];
}

function set_transient(string $transient, mixed $value, int $expiration = 0): bool {
  $GLOBALS['zippio_test_transients'][$transient] = [
    'value' => $value,
    'expires' => $expiration > 0 ? time() + $expiration : 0,
  ];

  return true;
}

function delete_transient(string $transient): bool {
  unset($GLOBALS['zippio_test_transients'][$transient]);

  return true;
}

/** @var array<int, array{timestamp: int, hook: string, args: array<int, mixed>}> */
$GLOBALS['zippio_test_scheduled_events'] = [];

function zippio_test_reset_scheduled_events(): void {
  $GLOBALS['zippio_test_scheduled_events'] = [];
}

/**
 * @return array<int, array{timestamp: int, hook: string, args: array<int, mixed>}>
 */
function zippio_test_get_scheduled_events(): array {
  return $GLOBALS['zippio_test_scheduled_events'];
}

function wp_unique_id(string $prefix = ''): string {
  static $id_counter = 0;

  return $prefix.(string) ++$id_counter;
}

function wp_generate_uuid4(): string {
  static $uuid_counter = 0;
  ++$uuid_counter;

  return sprintf('00000000-0000-4000-8000-%012x', $uuid_counter);
}

function wp_generate_password(int $length = 12, bool $special_chars = true, bool $extra_special_chars = false): string {
  if (!isset($GLOBALS['zippio_test_password_counter'])) {
    $GLOBALS['zippio_test_password_counter'] = 0;
  }

  ++$GLOBALS['zippio_test_password_counter'];

  return str_pad((string) $GLOBALS['zippio_test_password_counter'], $length, 'x', STR_PAD_RIGHT);
}

function zippio_test_reset_password_counter(): void {
  $GLOBALS['zippio_test_password_counter'] = 0;
}

/** @var array<string, true> */
$GLOBALS['zippio_test_uploaded_files'] = [];

function zippio_test_reset_uploaded_files(): void {
  $GLOBALS['zippio_test_uploaded_files'] = [];
}

function zippio_test_register_uploaded_file(string $path): void {
  $GLOBALS['zippio_test_uploaded_files'][$path] = true;
}

function zippio_is_uploaded_file(string $filename): bool {
  return isset($GLOBALS['zippio_test_uploaded_files'][$filename]);
}

function zippio_move_uploaded_file(string $from, string $to): bool {
  if (!zippio_is_uploaded_file($from)) {
    return false;
  }

  $destination_dir = dirname($to);
  if (!is_dir($destination_dir) && !wp_mkdir_p($destination_dir)) {
    return false;
  }

  if (!copy($from, $to)) {
    return false;
  }

  unset($GLOBALS['zippio_test_uploaded_files'][$from]);

  return true;
}

function wp_schedule_single_event(int $timestamp, string $hook, array $args = [], bool $wp_error = false): bool {
  $result = apply_filters('zippio_test_schedule_single_event_result', true, $timestamp, $hook, $args);
  if ($result === false) {
    return false;
  }

  $GLOBALS['zippio_test_scheduled_events'][] = [
    'timestamp' => $timestamp,
    'hook' => $hook,
    'args' => $args,
    'recurring' => false,
  ];

  return true;
}

function wp_schedule_event(int $timestamp, string $recurrence, string $hook, array $args = [], bool $wp_error = false): bool {
  $GLOBALS['zippio_test_scheduled_events'][] = [
    'timestamp' => $timestamp,
    'hook' => $hook,
    'args' => $args,
    'recurrence' => $recurrence,
    'recurring' => true,
  ];

  return true;
}

function wp_next_scheduled(string $hook, array $args = []): false|int {
  foreach ($GLOBALS['zippio_test_scheduled_events'] ?? [] as $event) {
    if ($event['hook'] === $hook && $event['args'] === $args) {
      return $event['timestamp'];
    }
  }

  return false;
}

function wp_unschedule_event(int $timestamp, string $hook, array $args = [], bool $wp_error = false): bool {
  foreach ($GLOBALS['zippio_test_scheduled_events'] ?? [] as $index => $event) {
    if (
      $event['hook'] === $hook
      && $event['timestamp'] === $timestamp
      && $event['args'] === $args
    ) {
      unset($GLOBALS['zippio_test_scheduled_events'][$index]);
      $GLOBALS['zippio_test_scheduled_events'] = array_values($GLOBALS['zippio_test_scheduled_events']);

      return true;
    }
  }

  return false;
}

/** @var list<bool> */
$GLOBALS['zippio_test_spawn_cron_calls'] = [];

function zippio_test_reset_spawn_cron_calls(): void {
  $GLOBALS['zippio_test_spawn_cron_calls'] = [];
}

/**
 * @return list<bool>
 */
function zippio_test_get_spawn_cron_calls(): array {
  return $GLOBALS['zippio_test_spawn_cron_calls'] ?? [];
}

function spawn_cron(): bool {
  $GLOBALS['zippio_test_spawn_cron_calls'][] = true;

  return true;
}

function wp_normalize_path(string $path): string {
  $path = str_replace('\\', '/', $path);
  $path = preg_replace('|(?<=.)/+|', '/', $path) ?? $path;

  if (str_starts_with($path, './')) {
    $path = substr($path, 2);
  }

  return $path;
}

/** @var array<string, array<int, array<int, callable>>> */
$GLOBALS['zippio_test_action_hooks'] = [];

function add_action(string $hook, callable $callback, int $priority = 10, int $accepted_args = 1): bool {
  $GLOBALS['zippio_test_action_hooks'][$hook][$priority][] = $callback;

  return true;
}

function remove_action(string $hook, callable $callback, int $priority = 10): bool {
  if (!isset($GLOBALS['zippio_test_action_hooks'][$hook][$priority])) {
    return false;
  }

  foreach ($GLOBALS['zippio_test_action_hooks'][$hook][$priority] as $index => $registered) {
    if ($registered === $callback) {
      unset($GLOBALS['zippio_test_action_hooks'][$hook][$priority][$index]);

      return true;
    }
  }

  return false;
}

function remove_all_actions(string $hook): void {
  unset($GLOBALS['zippio_test_action_hooks'][$hook]);
}

/** @var array<string, list<array{0: string, 1: string, 2: string, 3: string}>> */
$GLOBALS['submenu'] = [];

/** @var array<string, string> */
$GLOBALS['admin_page_hooks'] = [];

function zippio_test_reset_admin_menu_globals(): void {
  $GLOBALS['submenu'] = [];
  $GLOBALS['admin_page_hooks'] = [];
}

function get_plugin_page_hookname(string $plugin_page, string $parent_page = ''): string {
  global $admin_page_hooks;

  if ($parent_page !== '' && isset($admin_page_hooks[$parent_page.':'.$plugin_page])) {
    return $admin_page_hooks[$parent_page.':'.$plugin_page];
  }

  return $admin_page_hooks[$plugin_page] ?? '';
}

function add_submenu_page(
  string $parent_slug,
  string $page_title,
  string $menu_title,
  string $capability,
  string $menu_slug,
  callable|string $callback = '',
  int $position = null,
): string|false {
  global $submenu, $admin_page_hooks;

  $hookname = $parent_slug.'_page_'.$menu_slug;
  $admin_page_hooks[$parent_slug.':'.$menu_slug] = $hookname;
  $admin_page_hooks[$menu_slug] = $hookname;

  if (!isset($submenu[$parent_slug])) {
    $submenu[$parent_slug] = [];
  }

  $submenu[$parent_slug][] = [$menu_title, $capability, $menu_slug, $page_title];

  if (is_callable($callback)) {
    add_action($hookname, $callback);
  }

  return $hookname;
}

/**
 * @return array<int, string>|false
 */
function remove_submenu_page(string $menu_slug, string $submenu_slug): array|false {
  global $submenu;

  if (!isset($submenu[$menu_slug])) {
    return false;
  }

  foreach ($submenu[$menu_slug] as $index => $item) {
    if ($submenu_slug === $item[2]) {
      $removed = $item;
      unset($submenu[$menu_slug][$index]);

      return $removed;
    }
  }

  return false;
}

/** @var array<int, array{hook: string, args: array<int, mixed>}> */
$GLOBALS['zippio_test_actions'] = [];

function zippio_test_reset_actions(): void {
  $GLOBALS['zippio_test_actions'] = [];
  $GLOBALS['zippio_test_action_hooks'] = [];
}

function do_action(string $hook, mixed ...$args): void {
  zippio_test_mark_action_done($hook);

  $GLOBALS['zippio_test_actions'][] = [
    'hook' => $hook,
    'args' => $args,
  ];

  if (!isset($GLOBALS['zippio_test_action_hooks'][$hook])) {
    return;
  }

  $callbacks_by_priority = $GLOBALS['zippio_test_action_hooks'][$hook];
  ksort($callbacks_by_priority);

  foreach ($callbacks_by_priority as $callbacks) {
    foreach ($callbacks as $callback) {
      $callback(...$args);
    }
  }
}

function check_admin_referer(string $action = '-1', string $query_arg = '_wpnonce'): void {
  $nonce = $_REQUEST[$query_arg] ?? $_REQUEST['_wpnonce'] ?? '';

  if (!wp_verify_nonce(is_string($nonce) ? $nonce : '', $action)) {
    wp_die('Nonce verification failed');
  }
}

function check_ajax_referer(string $action, string|false $query_arg = false, bool $die = true): bool {
  $arg = $query_arg !== false && $query_arg !== '' ? $query_arg : '_wpnonce';
  $nonce = $_REQUEST[$arg] ?? '';

  if (!wp_verify_nonce(is_string($nonce) ? $nonce : '', $action)) {
    if ($die) {
      wp_die('Nonce verification failed');
    }

    return false;
  }

  return true;
}

function wp_create_nonce(string $action): string {
  return 'test-nonce-'.$action;
}

function wp_nonce_field(string $action, string $name = '_wpnonce', bool $referer = true, bool $display = true): string {
  $field = '<input type="hidden" id="'.$name.'" name="'.$name.'" value="'.esc_attr(wp_create_nonce($action)).'" />';
  if ($display) {
    echo $field;

    return '';
  }

  return $field;
}

function wp_nonce_url(string $actionurl, string $action = '-1', string $name = '_wpnonce'): string {
  return add_query_arg($name, wp_create_nonce($action), $actionurl);
}

function admin_url(string $path = ''): string {
  return home_url('/wp-admin/'.ltrim($path, '/'));
}

/** @var array<int, array<string, mixed>> */
$GLOBALS['zippio_test_wp_mail_calls'] = [];

class Zippio_Test_PHPMailer {
  /** @var array<int, array{path: string, name: string}> */
  public array $attachments = [];

  public bool $smtp_enabled = false;

  public string $Host = '';

  public bool $SMTPAuth = false;

  public int $Port = 0;

  public string $Username = '';

  public string $Password = '';

  public string $SMTPSecure = '';

  public function addAttachment(string $path, string $name = ''): void {
    $this->attachments[] = ['path' => $path, 'name' => $name];
  }

  public function isSMTP(): void {
    $this->smtp_enabled = true;
  }
}

function zippio_test_reset_wp_mail(): void {
  $GLOBALS['zippio_test_wp_mail_calls'] = [];
  unset($GLOBALS['zippio_test_wp_mail_result'], $GLOBALS['zippio_test_last_phpmailer']);
}

/**
 * @return array<int, array<string, mixed>>
 */
function zippio_test_get_wp_mail_calls(): array {
  return $GLOBALS['zippio_test_wp_mail_calls'] ?? [];
}

function wp_mail(
  string $to,
  string $subject,
  string $message,
  array|string $headers = '',
  array $attachments = [],
): bool {
  $phpmailer = new Zippio_Test_PHPMailer();
  $GLOBALS['zippio_test_last_phpmailer'] = $phpmailer;
  do_action('phpmailer_init', $phpmailer);

  $GLOBALS['zippio_test_wp_mail_calls'][] = [
    'to' => $to,
    'subject' => $subject,
    'message' => $message,
    'headers' => $headers,
    'attachments' => $attachments,
  ];

  return (bool) ($GLOBALS['zippio_test_wp_mail_result'] ?? true);
}

function zippio_test_get_last_phpmailer(): ?Zippio_Test_PHPMailer {
  $phpmailer = $GLOBALS['zippio_test_last_phpmailer'] ?? null;

  return $phpmailer instanceof Zippio_Test_PHPMailer ? $phpmailer : null;
}

/** @var array<string, array<string, mixed>> */
$GLOBALS['zippio_test_enqueued_scripts'] = [];

/** @var array<string, array<int, string>> */
$GLOBALS['zippio_test_inline_scripts'] = [];

/** @var array<string, array<string, mixed>> */
$GLOBALS['zippio_test_localized_scripts'] = [];

/** @var array<string, array<string, mixed>> */
$GLOBALS['zippio_test_enqueued_styles'] = [];

/** @var array<string, array<int, string>> */
$GLOBALS['zippio_test_inline_styles'] = [];

/** @var array<string, array<string, mixed>> */
$GLOBALS['zippio_test_registered_styles'] = [];

function zippio_test_reset_enqueued_assets(): void {
  $GLOBALS['zippio_test_enqueued_scripts'] = [];
  $GLOBALS['zippio_test_inline_scripts'] = [];
  $GLOBALS['zippio_test_localized_scripts'] = [];
  $GLOBALS['zippio_test_enqueued_styles'] = [];
  $GLOBALS['zippio_test_inline_styles'] = [];
  $GLOBALS['zippio_test_registered_styles'] = [];
  zippio_test_reset_asset_manifests();
}

$GLOBALS['zippio_test_theme_root'] = '';

function zippio_test_set_theme_root(string $path): void {
  $GLOBALS['zippio_test_theme_root'] = rtrim($path, '/');
}

function zippio_test_reset_theme_root(): void {
  $GLOBALS['zippio_test_theme_root'] = '';
}

function get_theme_file_path(string $file = ''): string {
  $root = (string) ($GLOBALS['zippio_test_theme_root'] ?? '');
  if ($root === '') {
    return $file;
  }

  if ($file === '') {
    return $root;
  }

  return $root.'/'.ltrim($file, '/');
}

function get_theme_file_uri(string $file = ''): string {
  $relative = ltrim($file, '/');

  return 'https://example.com/wp-content/themes/zippio/'.$relative;
}

function zippio_test_seed_theme_zia_widget_manifest(?string $theme_root = null): void {
  $theme_root = $theme_root ?? (string) ($GLOBALS['zippio_test_theme_root'] ?? '');
  if ($theme_root === '') {
    return;
  }

  $dir = rtrim($theme_root, '/').'/assets/zia-widget/';
  if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
    return;
  }

  $js_relative_path = 'js/main-test.js';
  $js_path = $dir.$js_relative_path;
  $js_dir = dirname($js_path);
  if (!is_dir($js_dir) && !mkdir($js_dir, 0777, true) && !is_dir($js_dir)) {
    return;
  }

  zippio_test_write_plugin_asset_file($js_path, "export default 'theme-zia-test';\n");

  $css_relative_path = 'css/main-test.css';
  $css_path = $dir.$css_relative_path;
  $css_dir = dirname($css_path);
  if (!is_dir($css_dir) && !mkdir($css_dir, 0777, true) && !is_dir($css_dir)) {
    return;
  }

  zippio_test_write_plugin_asset_file($css_path, ".zippio-zia { display: block; }\n");

  $manifest = [
    'src/main.ts' => [
      'file' => $js_relative_path,
      'isEntry' => true,
      'css' => [$css_relative_path],
    ],
  ];

  zippio_test_write_plugin_asset_file($dir.'manifest.json', json_encode($manifest, JSON_PRETTY_PRINT)."\n");
}

function zippio_test_remove_theme_zia_widget_manifest(?string $theme_root = null): void {
  $theme_root = $theme_root ?? (string) ($GLOBALS['zippio_test_theme_root'] ?? '');
  if ($theme_root === '') {
    return;
  }

  $dir = rtrim($theme_root, '/').'/assets/zia-widget/';
  if (!is_dir($dir)) {
    return;
  }

  $iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::CHILD_FIRST,
  );

  foreach ($iterator as $item) {
    if ($item->isDir()) {
      rmdir($item->getPathname());
      continue;
    }

    unlink($item->getPathname());
  }

  rmdir($dir);
}

/**
 * @var array<string, string>
 */
$GLOBALS['zippio_test_asset_manifest_paths'] = [];

/**
 * Snapshots of compiled manifest.json captured before tests mutate assets/.
 *
 * @var array<string, string>
 */
$GLOBALS['zippio_test_compiled_asset_manifest_snapshots'] = [];

function zippio_test_snapshot_compiled_asset_manifests(string $plugin_dir): void {
  foreach (['admin', 'public', 'zia-widget'] as $context) {
    $manifest_path = rtrim($plugin_dir, '/').'/assets/'.$context.'/manifest.json';
    if (is_readable($manifest_path)) {
      $GLOBALS['zippio_test_compiled_asset_manifest_snapshots'][$context] = (string) file_get_contents($manifest_path);
    }
  }
}

function zippio_test_write_plugin_asset_file(string $path, string $content): void {
  file_put_contents($path, $content);
  @chmod($path, 0644);
}

function zippio_test_fix_compiled_asset_manifest_permissions(string $plugin_dir): void {
  $plugin_dir = rtrim($plugin_dir, '/');

  foreach (['admin', 'public', 'zia-widget'] as $context) {
    $manifest_path = $plugin_dir.'/assets/'.$context.'/manifest.json';
    if (is_file($manifest_path)) {
      @chmod($manifest_path, 0644);
    }
  }
}

function zippio_test_restore_compiled_asset_manifests(?string $plugin_dir = null): void {
  $snapshots = $GLOBALS['zippio_test_compiled_asset_manifest_snapshots'] ?? [];
  if ($snapshots === []) {
    return;
  }

  if ($plugin_dir === null) {
    if (!defined('ZIPPIO_PLUGIN_DIR')) {
      return;
    }

    $plugin_dir = ZIPPIO_PLUGIN_DIR;
  }

  $plugin_dir = rtrim($plugin_dir, '/');

  foreach ($snapshots as $context => $content) {
    if (!is_string($context) || !is_string($content) || $content === '') {
      continue;
    }

    $dir = $plugin_dir.'/assets/'.$context.'/';
    if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
      continue;
    }

    zippio_test_write_plugin_asset_file($dir.'manifest.json', $content);
  }

  zippio_test_fix_compiled_asset_manifest_permissions($plugin_dir);
}

function zippio_test_seed_asset_manifest(string $context, bool $with_css = false): void {
  if (!defined('ZIPPIO_PLUGIN_DIR')) {
    return;
  }

  $dir = ZIPPIO_PLUGIN_DIR.'assets/'.$context.'/';
  if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
    return;
  }

  $manifest_path = $dir.'manifest.json';
  $GLOBALS['zippio_test_asset_manifest_paths'][$context] = $manifest_path;

  $js_relative_path = 'js/main-test.js';
  $js_path = $dir.$js_relative_path;
  $js_dir = dirname($js_path);
  if (!is_dir($js_dir) && !mkdir($js_dir, 0777, true) && !is_dir($js_dir)) {
    return;
  }

  $css_files = [];
  if ($with_css) {
    $css_relative_path = 'css/main-test.css';
    $css_path = $dir.$css_relative_path;
    $css_dir = dirname($css_path);
    if (!is_dir($css_dir) && !mkdir($css_dir, 0777, true) && !is_dir($css_dir)) {
      return;
    }

    zippio_test_write_plugin_asset_file($css_path, '/* test styles */');
    $css_files[] = $css_relative_path;
  }

  zippio_test_write_plugin_asset_file($js_path, '/* test bundle */');
  zippio_test_write_plugin_asset_file($manifest_path, (string) wp_json_encode([
    'src/main.ts' => [
      'file' => $js_relative_path,
      'css' => $css_files,
    ],
  ]));
}

function zippio_test_reset_asset_manifests(): void {
  $snapshots = $GLOBALS['zippio_test_compiled_asset_manifest_snapshots'] ?? [];

  foreach ($GLOBALS['zippio_test_asset_manifest_paths'] ?? [] as $context => $manifest_path) {
    if (!is_string($manifest_path)) {
      continue;
    }

    $asset_dir = dirname($manifest_path);
    $js_path = $asset_dir.'/js/main-test.js';
    if (is_file($js_path)) {
      unlink($js_path);
    }

    $css_path = $asset_dir.'/css/main-test.css';
    if (is_file($css_path)) {
      unlink($css_path);
    }

    $snapshot = is_string($context) ? ($snapshots[$context] ?? null) : null;
    if (!is_string($snapshot) || $snapshot === '') {
      if (is_file($manifest_path)) {
        unlink($manifest_path);
      }
    }
  }

  $GLOBALS['zippio_test_asset_manifest_paths'] = [];
  zippio_test_restore_compiled_asset_manifests();
}

/**
 * @return array<string, array<string, mixed>>
 */
function zippio_test_get_enqueued_scripts(): array {
  return $GLOBALS['zippio_test_enqueued_scripts'] ?? [];
}

/**
 * @return array<string, array<int, string>>
 */
function zippio_test_get_inline_scripts(): array {
  return $GLOBALS['zippio_test_inline_scripts'] ?? [];
}

/**
 * @return array<string, array<string, mixed>>
 */
function zippio_test_get_localized_scripts(): array {
  return $GLOBALS['zippio_test_localized_scripts'] ?? [];
}

/**
 * @return array<string, array<string, mixed>>
 */
function zippio_test_get_enqueued_styles(): array {
  return $GLOBALS['zippio_test_enqueued_styles'] ?? [];
}

/**
 * @return array<string, array<int, string>>
 */
function zippio_test_get_inline_styles(): array {
  return $GLOBALS['zippio_test_inline_styles'] ?? [];
}

function wp_style_is(string $handle, string $status = 'enqueued'): bool {
  if ($status === 'registered') {
    return isset($GLOBALS['zippio_test_registered_styles'][$handle]);
  }

  if ($status !== 'enqueued') {
    return false;
  }

  return isset($GLOBALS['zippio_test_enqueued_styles'][$handle]);
}

function wp_script_is(string $handle, string $status = 'enqueued'): bool {
  if ($status !== 'enqueued') {
    return false;
  }

  return isset($GLOBALS['zippio_test_enqueued_scripts'][$handle]);
}

function wp_localize_script(string $handle, string $object_name, array $l10n): bool {
  if (!isset($GLOBALS['zippio_test_localized_scripts'][$handle])) {
    $GLOBALS['zippio_test_localized_scripts'][$handle] = [];
  }

  $GLOBALS['zippio_test_localized_scripts'][$handle][$object_name] = $l10n;

  return true;
}

function wp_enqueue_script(
  string $handle,
  string $src = '',
  array $deps = [],
  mixed $ver = false,
  bool $in_footer = false,
): bool {
  $GLOBALS['zippio_test_enqueued_scripts'][$handle] = [
    'src' => $src,
    'deps' => $deps,
    'ver' => $ver,
    'in_footer' => $in_footer,
  ];

  return true;
}

function wp_script_add_data(string $handle, string $key, mixed $value): bool {
  if (!isset($GLOBALS['zippio_test_enqueued_scripts'][$handle])) {
    return false;
  }

  if (!isset($GLOBALS['zippio_test_enqueued_scripts'][$handle]['data'])) {
    $GLOBALS['zippio_test_enqueued_scripts'][$handle]['data'] = [];
  }

  $GLOBALS['zippio_test_enqueued_scripts'][$handle]['data'][$key] = $value;

  return true;
}

function wp_register_script(
  string $handle,
  string $src,
  array $deps = [],
  mixed $ver = false,
  bool $in_footer = false,
): bool {
  return wp_enqueue_script($handle, $src, $deps, $ver, $in_footer);
}

function wp_add_inline_script(string $handle, string $data, string $position = 'after'): bool {
  if (!isset($GLOBALS['zippio_test_inline_scripts'][$handle])) {
    $GLOBALS['zippio_test_inline_scripts'][$handle] = [];
  }

  $GLOBALS['zippio_test_inline_scripts'][$handle][] = $data;

  return true;
}

function wp_enqueue_style(
  string $handle,
  string|false $src = '',
  array $deps = [],
  mixed $ver = false,
  string $media = 'all',
): bool {
  $GLOBALS['zippio_test_enqueued_styles'][$handle] = [
    'src' => $src,
    'deps' => $deps,
    'ver' => $ver,
    'media' => $media,
  ];

  return true;
}

function wp_register_style(
  string $handle,
  string|false $src,
  array $deps = [],
  mixed $ver = false,
  string $media = 'all',
): bool {
  $GLOBALS['zippio_test_registered_styles'][$handle] = [
    'src' => $src,
    'deps' => $deps,
    'ver' => $ver,
    'media' => $media,
  ];

  return true;
}

function wp_add_inline_style(string $handle, string $data): bool {
  if (!isset($GLOBALS['zippio_test_inline_styles'][$handle])) {
    $GLOBALS['zippio_test_inline_styles'][$handle] = [];
  }

  $GLOBALS['zippio_test_inline_styles'][$handle][] = $data;

  return true;
}

function wp_enqueue_editor(): void {
}

function wp_enqueue_media(): void {
}

class Zippio_Test_WPDB {
  public string $prefix = 'wp_';
  public string $options = 'wp_options';
  public int $insert_id = 0;
  public string $last_error = '';

  /** @var array<string, true> */
  public array $existing_tables = [];

  /** @var array<int, array<string, mixed>> */
  public array $forms = [];

  /** @var array<int, array<string, mixed>> */
  public array $submission_jobs = [];

  /** @var array<int, array<string, mixed>> */
  public array $slot_holds = [];

  /** @var array<string, array{uuid: string, first: string, last: string}> */
  public array $servicem8_staffs = [];

  /** @var array<string, array{uuid: string, name: string}> */
  public array $servicem8_categories = [];

  /** @var array<string, array<string, true>> */
  public array $table_indexes = [];

  /** @var array<string, array<string, true>> */
  public array $table_columns = [];

  /** @var list<string> */
  public array $queries = [];

  public bool $in_transaction = false;

  /** @var array{slot_holds: array<int, array<string, mixed>>, submission_jobs: array<int, array<string, mixed>>, insert_id: int}|null */
  public ?array $transaction_snapshot = null;

  public function get_charset_collate(): string {
    return 'DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
  }

  public function prepare(string $query, mixed ...$args): string {
    if (count($args) === 0) {
      return $query;
    }

    $prepared = $query;
    foreach ($args as $arg) {
      if (!preg_match('/%(?:d|s|f)/', $prepared, $matches, PREG_OFFSET_CAPTURE)) {
        break;
      }

      $placeholder = $matches[0][0];
      if ($placeholder === '%d') {
        $replacement = (string) (int) $arg;
      } elseif ($placeholder === '%f') {
        $replacement = (string) (float) $arg;
      } else {
        $replacement = is_string($arg) ? "'".$arg."'": "'".(string) $arg."'";
      }

      $position = $matches[0][1];
      $prepared = substr_replace($prepared, $replacement, $position, strlen($placeholder));
    }

    return $prepared;
  }

  /**
   * @param array<string, mixed> $data
   * @param array<int, string> $format
   */
  public function insert(string $table, array $data, array $format = []): int|false {
    $this->last_error = '';

    if (str_contains($table, 'zippio_slot_holds')) {
      if (!empty($GLOBALS['zippio_test_slot_hold_insert_fails'])) {
        $this->last_error = 'insert failed';

        return false;
      }

      $staff_uuid = (string) ($data['staff_uuid'] ?? '');
      $slot_start = (string) ($data['slot_start'] ?? '');
      foreach ($this->slot_holds as $row) {
        if (($row['staff_uuid'] ?? '') === $staff_uuid && ($row['slot_start'] ?? '') === $slot_start) {
          $this->last_error = "Duplicate entry '{$staff_uuid}-{$slot_start}' for key 'staff_uuid_slot_start'";

          return false;
        }
      }

      $this->insert_id++;
      $row = $data;
      $row['id'] = (string) $this->insert_id;
      $this->slot_holds[$this->insert_id] = $row;

      return 1;
    }

    if (str_contains($table, 'zippio_submission_jobs')) {
      if (!empty($GLOBALS['zippio_test_submission_job_insert_fails'])) {
        return false;
      }

      $this->insert_id++;
      $row = $data;
      $row['id'] = (string) $this->insert_id;
      $now = gmdate('Y-m-d H:i:s');
      $row['updated_at'] = $row['updated_at'] ?? $now;
      $row['created_at'] = $row['created_at'] ?? $now;
      $this->submission_jobs[$this->insert_id] = $row;

      return 1;
    }

    if (str_contains($table, 'zippio_forms')) {
      $this->insert_id++;
      $row = $data;
      $row['id'] = (string) $this->insert_id;
      $row['created_at'] = $row['created_at'] ?? '2026-01-01 00:00:00';
      $row['updated_at'] = $row['updated_at'] ?? '2026-01-01 00:00:00';
      $this->forms[$this->insert_id] = $row;

      return 1;
    }

    return false;
  }

  /**
   * @param array<string, mixed> $data
   * @param array<string, mixed> $where
   * @param array<int, string> $format
   * @param array<int, string> $where_format
   */
  public function update(
    string $table,
    array $data,
    array $where,
    array $format = [],
    array $where_format = [],
  ): int|false {
    if (str_contains($table, 'zippio_forms')) {
      foreach ($this->forms as $id => $row) {
        if (!$this->row_matches_where($row, $where)) {
          continue;
        }

        $this->forms[$id] = array_merge($row, $data, ['updated_at' => '2026-01-01 00:00:00']);

        return 1;
      }

      return false;
    }

    if (!str_contains($table, 'zippio_submission_jobs')) {
      return false;
    }

    foreach ($this->submission_jobs as $id => $row) {
      if (!$this->row_matches_where($row, $where)) {
        continue;
      }

      $this->submission_jobs[$id] = array_merge($row, $data);

      return 1;
    }

    return false;
  }

  /**
   * @param array<string, mixed> $where
   * @param array<int, string> $where_format
   */
  public function delete(string $table, array $where, array $where_format = []): int|false {
    if (str_contains($table, 'zippio_forms')) {
      foreach ($this->forms as $id => $row) {
        if ($this->row_matches_where($row, $where)) {
          unset($this->forms[$id]);

          return 1;
        }
      }

      return false;
    }

    if (str_contains($table, 'zippio_slot_holds')) {
      foreach ($this->slot_holds as $id => $row) {
        if ($this->row_matches_where($row, $where)) {
          unset($this->slot_holds[$id]);

          return 1;
        }
      }

      return false;
    }

    if (!str_contains($table, 'zippio_submission_jobs')) {
      return false;
    }

    foreach ($this->submission_jobs as $id => $row) {
      if ($this->row_matches_where($row, $where)) {
        unset($this->submission_jobs[$id]);

        return 1;
      }
    }

    return false;
  }

  /**
   * @return array<string, mixed>|null
   */
  public function get_row(string $query, string $output = OBJECT, int $y = 0): ?array {
    if (preg_match('/job_id = \'([^\']+)\'/', $query, $matches)) {
      foreach ($this->submission_jobs as $row) {
        if (($row['job_id'] ?? '') === $matches[1]) {
          return $output === ARRAY_A ? $row : $row;
        }
      }

      return null;
    }

    if (!preg_match('/WHERE id = (\d+)/', $query, $matches)) {
      return null;
    }

    $id = (int) $matches[1];
    $row = $this->forms[$id] ?? null;

    if ($row === null) {
      return null;
    }

    return $output === ARRAY_A ? $row : $row;
  }

  /**
   * @return array<int, array<string, mixed>>
   */
  public function get_results(string $query, string $output = OBJECT): array {
    if (preg_match(
      "/SELECT option_name, option_value FROM \\S+ WHERE option_name LIKE '([^']+)'/",
      $query,
      $like_matches,
    )) {
      $like = $like_matches[1];
      $prefix = str_ends_with($like, '%') ? substr($like, 0, -1) : $like;
      $rows = [];
      foreach ($GLOBALS['zippio_test_options'] ?? [] as $name => $value) {
        if (!is_string($name) || !str_starts_with($name, $prefix)) {
          continue;
        }
        $rows[] = [
          'option_name' => $name,
          'option_value' => maybe_serialize($value),
        ];
      }

      return $rows;
    }

    if (preg_match(
      "/SHOW INDEX FROM `([^`]+)` WHERE Key_name = '([^']+)'/",
      $query,
      $matches,
    )) {
      $table = $matches[1];
      $key_name = $matches[2];

      if (isset($this->table_indexes[$table][$key_name])) {
        return [['Key_name' => $key_name]];
      }

      return [];
    }

    if (preg_match(
      "/SHOW COLUMNS FROM `([^`]+)` LIKE '([^']+)'/",
      $query,
      $matches,
    )) {
      $table = $matches[1];
      $column = $matches[2];

      if (isset($this->table_columns[$table][$column])) {
        return [['Field' => $column]];
      }

      return [];
    }

    if (str_contains($query, 'zippio_forms')) {
      $rows = array_values($this->forms);

      return $output === ARRAY_A ? $rows : $rows;
    }

    if (str_contains($query, 'zippio_servicem8_job_staffs')) {
      if (str_contains($query, 'SELECT uuid, first, last')) {
        $rows = array_values($this->servicem8_staffs);
        usort(
          $rows,
          static fn(array $left, array $right): int => strcmp(
            ($left['first'] ?? '').($left['last'] ?? ''),
            ($right['first'] ?? '').($right['last'] ?? ''),
          ),
        );

        return $output === ARRAY_A ? $rows : $rows;
      }

      if (str_contains($query, 'SELECT first, last')) {
        $rows = array_map(
          static fn(array $row): array => [
            'first' => $row['first'] ?? '',
            'last' => $row['last'] ?? '',
          ],
          array_values($this->servicem8_staffs),
        );
        usort(
          $rows,
          static fn(array $left, array $right): int => strcmp(
            ($left['first'] ?? '').($left['last'] ?? ''),
            ($right['first'] ?? '').($right['last'] ?? ''),
          ),
        );

        return $output === ARRAY_A ? $rows : $rows;
      }
    }

    if (str_contains($query, 'zippio_servicem8_job_categories')) {
      if (str_contains($query, 'SELECT uuid, name')) {
        $rows = array_values($this->servicem8_categories);
        usort(
          $rows,
          static fn(array $left, array $right): int => strcmp((string) ($left['name'] ?? ''), (string) ($right['name'] ?? '')),
        );

        return $output === ARRAY_A ? $rows : $rows;
      }

      if (str_contains($query, 'SELECT name')) {
        $rows = array_map(
          static fn(array $row): array => ['name' => $row['name'] ?? ''],
          array_values($this->servicem8_categories),
        );
        usort(
          $rows,
          static fn(array $left, array $right): int => strcmp((string) ($left['name'] ?? ''), (string) ($right['name'] ?? '')),
        );

        return $output === ARRAY_A ? $rows : $rows;
      }
    }

    if (str_contains($query, 'zippio_slot_holds')) {
      $staff_uuid = null;
      $window_end = null;
      $window_start = null;
      if (preg_match("/staff_uuid = '([^']+)'/", $query, $staff_match)) {
        $staff_uuid = $staff_match[1];
      }
      if (preg_match("/slot_start < '([^']+)'/", $query, $end_match)) {
        $window_end = $end_match[1];
      }
      if (preg_match("/DATE_ADD\\(slot_start, INTERVAL 1 HOUR\\) > '([^']+)'/", $query, $start_match)) {
        $window_start = $start_match[1];
      }

      $rows = [];
      foreach ($this->slot_holds as $row) {
        if ($staff_uuid !== null && ($row['staff_uuid'] ?? '') !== $staff_uuid) {
          continue;
        }

        $slot_start = (string) ($row['slot_start'] ?? '');
        $hold_end = $this->datetime_plus_one_hour($slot_start);
        if ($window_end !== null && $slot_start >= $window_end) {
          continue;
        }
        if ($window_start !== null && $hold_end <= $window_start) {
          continue;
        }

        $rows[] = $output === ARRAY_A ? [
          'staff_uuid' => $row['staff_uuid'] ?? '',
          'slot_start' => $slot_start,
          'submission_job_id' => $row['submission_job_id'] ?? '',
        ] : $row;
      }

      usort(
        $rows,
        static fn(array $left, array $right): int => strcmp(
          (string) ($left['slot_start'] ?? ''),
          (string) ($right['slot_start'] ?? ''),
        ),
      );

      return $rows;
    }

    if (str_contains($query, 'zippio_submission_jobs') && preg_match('/^\s*SELECT payload FROM/i', $query)) {
      $rows = [];
      foreach ($this->submission_jobs as $row) {
        $rows[] = $output === ARRAY_A ? ['payload' => $row['payload'] ?? ''] : $row;
      }

      return $rows;
    }

    if (!str_contains($query, 'zippio_submission_jobs')) {
      return [];
    }

    $status = null;
    $statuses = null;
    if (preg_match("/status IN \\('([^']+)'(?:, '([^']+)')*\\)/", $query, $status_in_match)) {
      preg_match_all("/'([^']+)'/", $status_in_match[0], $status_list_match);
      $statuses = $status_list_match[1] ?? [];
    } elseif (preg_match('/status = \'([^\']+)\'/', $query, $status_match)) {
      $status = $status_match[1];
    }

    $due_before = null;
    if (preg_match('/next_run_at <= \'([^\']+)\'/', $query, $due_match)) {
      $due_before = $due_match[1];
    }

    $updated_before_cutoff = null;
    if (preg_match('/updated_at < DATE_SUB\(NOW\(\), INTERVAL (\d+) DAY\)/', $query, $age_match)) {
      $retention_days = (int) $age_match[1];
      $updated_before_cutoff = gmdate('Y-m-d H:i:s', time() - ($retention_days * DAY_IN_SECONDS));
    }

    $limit = PHP_INT_MAX;
    if (preg_match('/LIMIT (\d+)/', $query, $limit_match)) {
      $limit = (int) $limit_match[1];
    }

    $rows = [];
    foreach ($this->submission_jobs as $row) {
      if ($statuses !== null && $statuses !== [] && !in_array($row['status'] ?? '', $statuses, true)) {
        continue;
      }

      if ($status !== null && ($row['status'] ?? '') !== $status) {
        continue;
      }

      if ($due_before !== null && ($row['next_run_at'] ?? '') > $due_before) {
        continue;
      }

      if ($updated_before_cutoff !== null) {
        $updated_at = (string) ($row['updated_at'] ?? '');
        if ($updated_at === '' || $updated_at >= $updated_before_cutoff) {
          continue;
        }
      }

      $rows[] = $output === ARRAY_A ? $row : $row;
    }

    $sort_updated_desc = str_contains($query, 'ORDER BY updated_at DESC');
    $sort_id_asc = str_contains($query, 'ORDER BY id ASC');
    if ($sort_updated_desc) {
      usort(
        $rows,
        static function (array $left, array $right): int {
          $updated_cmp = strcmp((string) ($right['updated_at'] ?? ''), (string) ($left['updated_at'] ?? ''));
          if ($updated_cmp !== 0) {
            return $updated_cmp;
          }

          return ((int) ($right['id'] ?? 0)) <=> ((int) ($left['id'] ?? 0));
        },
      );
    } elseif ($sort_id_asc) {
      usort(
        $rows,
        static fn(array $left, array $right): int => ((int) ($left['id'] ?? 0)) <=> ((int) ($right['id'] ?? 0)),
      );
    } else {
      usort(
        $rows,
        static fn(array $left, array $right): int => strcmp((string) ($left['next_run_at'] ?? ''), (string) ($right['next_run_at'] ?? '')),
      );
    }

    $offset = 0;
    if (preg_match('/OFFSET (\d+)/', $query, $offset_match)) {
      $offset = (int) $offset_match[1];
    }

    if ($offset > 0) {
      $rows = array_slice($rows, $offset);
    }

    if (count($rows) > $limit) {
      $rows = array_slice($rows, 0, $limit);
    }

    return $rows;
  }

  public function get_var(string $query): ?string {
    if (preg_match("/SHOW TABLES LIKE '([^']+)'/", $query, $matches)) {
      $table = $matches[1];

      return isset($this->existing_tables[$table]) ? $table : null;
    }

    if (preg_match('/SELECT COUNT\(\*\) FROM .* WHERE status = \'([^\']+)\'/', $query, $matches)) {
      $count = 0;
      foreach ($this->submission_jobs as $row) {
        if (($row['status'] ?? '') === $matches[1]) {
          ++$count;
        }
      }

      return (string) $count;
    }

    if (preg_match("/SELECT 1 FROM .* WHERE status = '([^']+)' AND type = '([^']+)' LIMIT 1/", $query, $matches)) {
      foreach ($this->submission_jobs as $row) {
        if (($row['status'] ?? '') === $matches[1] && ($row['type'] ?? '') === $matches[2]) {
          return '1';
        }
      }

      return null;
    }

    return null;
  }

  public function query(string $query): int|false {
    $this->queries[] = $query;

    if (preg_match('/^\s*START\s+TRANSACTION/i', $query)) {
      $this->in_transaction = true;
      $this->transaction_snapshot = [
        'slot_holds' => $this->slot_holds,
        'submission_jobs' => $this->submission_jobs,
        'insert_id' => $this->insert_id,
      ];

      return 0;
    }

    if (preg_match('/^\s*ROLLBACK/i', $query)) {
      if ($this->transaction_snapshot !== null) {
        $this->slot_holds = $this->transaction_snapshot['slot_holds'];
        $this->submission_jobs = $this->transaction_snapshot['submission_jobs'];
        $this->insert_id = $this->transaction_snapshot['insert_id'];
      }

      $this->in_transaction = false;
      $this->transaction_snapshot = null;

      return 0;
    }

    if (preg_match('/^\s*COMMIT/i', $query)) {
      $this->in_transaction = false;
      $this->transaction_snapshot = null;

      return 0;
    }

    if (preg_match('/RENAME TABLE `([^`]+)` TO `([^`]+)`/', $query, $matches)) {
      $from = $matches[1];
      $to = $matches[2];
      if (isset($this->existing_tables[$from])) {
        unset($this->existing_tables[$from]);
        $this->existing_tables[$to] = true;
      }

      return 0;
    }

    if (preg_match(
      '/ALTER TABLE `([^`]+)` ADD UNIQUE KEY (\w+) \((\w+)\)/',
      $query,
      $matches,
    )) {
      $this->table_indexes[$matches[1]][$matches[2]] = true;

      return 0;
    }

    if (preg_match(
      '/ALTER TABLE `([^`]+)` ADD COLUMN appearance longtext NULL/',
      $query,
      $matches,
    )) {
      $this->table_columns[$matches[1]]['appearance'] = true;

      return 0;
    }

    if (str_contains($query, 'zippio_servicem8_job_staffs') && str_contains($query, 'INSERT INTO')) {
      if (preg_match(
        "/INSERT INTO `[^`]*zippio_servicem8_job_staffs` \\(`uuid`, `first`, `last`\\) VALUES \\('([^']+)', '([^']*)', '([^']*)'\\)/",
        $query,
        $matches,
      )) {
        $this->servicem8_staffs[$matches[1]] = [
          'uuid' => $matches[1],
          'first' => $matches[2],
          'last' => $matches[3],
        ];

        return 1;
      }
    }

    if (str_contains($query, 'zippio_servicem8_job_categories') && str_contains($query, 'INSERT INTO')) {
      if (preg_match(
        "/INSERT INTO `[^`]*zippio_servicem8_job_categories` \\(`uuid`, `name`\\) VALUES \\('([^']+)', '([^']*)'\\)/",
        $query,
        $matches,
      )) {
        $this->servicem8_categories[$matches[1]] = [
          'uuid' => $matches[1],
          'name' => $matches[2],
        ];

        return 1;
      }
    }

    if (str_contains($query, 'DELETE FROM') && str_contains($query, 'zippio_servicem8_job_staffs')) {
      if (str_contains($query, 'uuid NOT IN') && preg_match('/uuid NOT IN \(([^)]+)\)/', $query, $not_in_match)) {
        $allowed = [];
        if (preg_match_all("/'([^']+)'/", $not_in_match[1], $uuid_matches)) {
          $allowed = $uuid_matches[1];
        }

        foreach (array_keys($this->servicem8_staffs) as $uuid) {
          if (!in_array($uuid, $allowed, true)) {
            unset($this->servicem8_staffs[$uuid]);
          }
        }

        return 1;
      }

      $this->servicem8_staffs = [];

      return 1;
    }

    if (str_contains($query, 'DELETE FROM') && str_contains($query, 'zippio_servicem8_job_categories')) {
      if (str_contains($query, 'uuid NOT IN') && preg_match('/uuid NOT IN \(([^)]+)\)/', $query, $not_in_match)) {
        $allowed = [];
        if (preg_match_all("/'([^']+)'/", $not_in_match[1], $uuid_matches)) {
          $allowed = $uuid_matches[1];
        }

        foreach (array_keys($this->servicem8_categories) as $uuid) {
          if (!in_array($uuid, $allowed, true)) {
            unset($this->servicem8_categories[$uuid]);
          }
        }

        return 1;
      }

      $this->servicem8_categories = [];

      return 1;
    }

    if (str_contains($query, 'ALTER TABLE')) {
      return 1;
    }

    return false;
  }

  /**
   * @param array<string, mixed> $row
   * @param array<string, mixed> $where
   */
  private function row_matches_where(array $row, array $where): bool {
    foreach ($where as $column => $value) {
      $row_value = $row[$column] ?? null;
      if (is_numeric($row_value) && is_numeric($value)) {
        if ((int) $row_value !== (int) $value) {
          return false;
        }
        continue;
      }

      if ($row_value !== $value) {
        return false;
      }
    }

    return true;
  }

  private function datetime_plus_one_hour(string $value): string {
    $timestamp = strtotime($value);
    if ($timestamp === false) {
      return $value;
    }

    return date('Y-m-d H:i:s', $timestamp + 3600);
  }
}

function zippio_test_reset_slot_holds(): void {
  global $wpdb;

  if ($wpdb instanceof Zippio_Test_WPDB) {
    $wpdb->slot_holds = [];
    $wpdb->last_error = '';
  }
}

function zippio_test_set_slot_hold_insert_fails(bool $fails): void {
  if ($fails) {
    $GLOBALS['zippio_test_slot_hold_insert_fails'] = true;

    return;
  }

  unset($GLOBALS['zippio_test_slot_hold_insert_fails']);
}

function zippio_test_reset_slot_hold_insert_fails(): void {
  unset($GLOBALS['zippio_test_slot_hold_insert_fails']);
}

/**
 * @return array<int, array<string, mixed>>
 */
function zippio_test_get_slot_holds(): array {
  global $wpdb;

  if (!$wpdb instanceof Zippio_Test_WPDB) {
    return [];
  }

  return array_values($wpdb->slot_holds);
}

function zippio_test_reset_submission_jobs(): void {
  global $wpdb;

  if ($wpdb instanceof Zippio_Test_WPDB) {
    $wpdb->submission_jobs = [];
    $wpdb->insert_id = 0;
  }
}

function zippio_test_set_submission_job_insert_fails(bool $fails): void {
  if ($fails) {
    $GLOBALS['zippio_test_submission_job_insert_fails'] = true;

    return;
  }

  unset($GLOBALS['zippio_test_submission_job_insert_fails']);
}

function zippio_test_reset_submission_job_insert_fails(): void {
  unset($GLOBALS['zippio_test_submission_job_insert_fails']);
}

/**
 * @return array<int, array<string, mixed>>
 */
function zippio_test_get_submission_jobs(): array {
  global $wpdb;

  if (!$wpdb instanceof Zippio_Test_WPDB) {
    return [];
  }

  return array_values($wpdb->submission_jobs);
}

/**
 * @param array<string, mixed> $overrides
 */
function zippio_test_seed_submission_job(array $overrides = []): int {
  global $wpdb;

  if (!isset($GLOBALS['wpdb']) || !$wpdb instanceof Zippio_Test_WPDB) {
    zippio_test_reset_wpdb();
    $wpdb = $GLOBALS['wpdb'];
  }

  $wpdb->insert_id++;
  $id = $wpdb->insert_id;
  $now = gmdate('Y-m-d H:i:s');
  $row = array_merge([
    'id' => (string) $id,
    'job_id' => 'job-'.$id,
    'type' => 'email_admin',
    'form_id' => '1',
    'payload' => wp_json_encode(['data' => []]),
    'status' => 'pending',
    'attempts' => '0',
    'max_attempts' => '3',
    'next_run_at' => $now,
    'last_error' => null,
    'created_at' => $now,
    'updated_at' => $now,
  ], $overrides);
  $wpdb->submission_jobs[$id] = $row;

  return $id;
}

function zippio_test_reset_wpdb(): void {
  $GLOBALS['wpdb'] = new Zippio_Test_WPDB();
  zippio_test_reset_submission_jobs();
  zippio_test_reset_slot_holds();
  zippio_test_reset_submission_job_insert_fails();
  zippio_test_reset_slot_hold_insert_fails();
  if ($GLOBALS['wpdb'] instanceof Zippio_Test_WPDB) {
    $GLOBALS['wpdb']->forms = [];
    $GLOBALS['wpdb']->servicem8_staffs = [];
    $GLOBALS['wpdb']->servicem8_categories = [];
    $GLOBALS['wpdb']->table_indexes = [];
    $GLOBALS['wpdb']->table_columns = [];
    $GLOBALS['wpdb']->existing_tables = [];
    $GLOBALS['wpdb']->insert_id = 0;
  }
}

/**
 * @param array<string, mixed> $data
 */
function zippio_test_seed_form(int $id, array $data = []): void {
  global $wpdb;

  if (!isset($GLOBALS['wpdb']) || !$wpdb instanceof Zippio_Test_WPDB) {
    zippio_test_reset_wpdb();
    $wpdb = $GLOBALS['wpdb'];
  }

  $wpdb->forms[$id] = array_merge([
    'id' => (string) $id,
    'name' => 'Test Form',
    'fields' => '[]',
    'email' => '{}',
    'customer_email' => '{}',
    'servicem8' => '{}',
    'created_at' => '2026-01-01 00:00:00',
    'updated_at' => '2026-01-01 00:00:00',
  ], $data);
}

function zippio_test_reset_home_url(): void {
  $GLOBALS['zippio_test_home_url'] = 'https://example.com';
}

function zippio_test_set_home_url(string $url): void {
  $GLOBALS['zippio_test_home_url'] = $url;
}

function wp_timezone_string(): string {
  $timezone = get_option('timezone_string', '');
  if (is_string($timezone) && $timezone !== '') {
    return $timezone;
  }

  return 'UTC';
}

function wp_timezone(): DateTimeZone {
  return new DateTimeZone(wp_timezone_string());
}

function wp_date(string $format, ?int $timestamp = null, ?DateTimeZone $timezone = null): string {
  if ($timestamp === null) {
    $timestamp = time();
  }
  if ($timezone === null) {
    $timezone = wp_timezone();
  }

  $datetime = new DateTime('@'.$timestamp);
  $datetime->setTimezone($timezone);

  return $datetime->format($format);
}

class WP_Post {
  public int $ID = 0;

  public string $post_title = '';

  public string $post_content = '';

  public string $post_type = 'post';

  public string $post_status = 'publish';
}

class WP_Query {
  /** @var list<WP_Post> */
  public array $posts = [];

  public ?WP_Post $post = null;

  /**
   * @param array<string, mixed> $args
   */
  public function __construct(array $args = []) {
    $title = $args['title'] ?? null;
    $post_type = $args['post_type'] ?? 'post';

    if (!is_string($title) || $title === '') {
      return;
    }

    if (is_array($post_type)) {
      $post_types = $post_type;
    } else {
      $post_types = [$post_type];
    }

    foreach ($GLOBALS['zippio_test_pages'] ?? [] as $page) {
      if ($page->post_title === $title && in_array($page->post_type, $post_types, true)) {
        $this->posts = [$page];
        $this->post = $page;

        return;
      }
    }
  }

  public function have_posts(): bool {
    return $this->posts !== [];
  }
}

/** @var list<WP_Post> */
$GLOBALS['zippio_test_pages'] = [];

function zippio_test_reset_pages(): void {
  $GLOBALS['zippio_test_pages'] = [];
  unset($GLOBALS['zippio_test_last_wp_insert_post']);
}

function zippio_test_create_page(string $title, string $content = ''): WP_Post {
  $page = new WP_Post();
  $page->ID = count($GLOBALS['zippio_test_pages']) + 1;
  $page->post_title = $title;
  $page->post_content = $content;
  $page->post_type = 'page';
  $GLOBALS['zippio_test_pages'][] = $page;

  return $page;
}

/**
 * @return list<WP_Post>
 */
function zippio_test_get_pages(): array {
  return $GLOBALS['zippio_test_pages'] ?? [];
}

/**
 * @return array<string, mixed>|null
 */
function zippio_test_get_last_wp_insert_post(): ?array {
  $payload = $GLOBALS['zippio_test_last_wp_insert_post'] ?? null;

  return is_array($payload) ? $payload : null;
}

/**
 * @param array<string, mixed> $postarr
 */
function wp_insert_post(array $postarr, bool $wp_error = false): int|WP_Error {
  $page = new WP_Post();
  $page->ID = count($GLOBALS['zippio_test_pages']) + 1;
  $page->post_title = (string) ($postarr['post_title'] ?? '');
  $page->post_content = (string) ($postarr['post_content'] ?? '');
  $page->post_type = (string) ($postarr['post_type'] ?? 'post');
  $page->post_status = (string) ($postarr['post_status'] ?? 'publish');
  $GLOBALS['zippio_test_pages'][] = $page;
  $GLOBALS['zippio_test_last_wp_insert_post'] = $postarr;

  return $page->ID;
}

/**
 * @param int|WP_Post|null $post
 */
function get_post(int|WP_Post|null $post = null, string $output = OBJECT, string $filter = 'raw'): WP_Post|array|null {
  if ($post instanceof WP_Post) {
    return $post;
  }

  if ($post === null) {
    return null;
  }

  $post_id = (int) $post;
  foreach ($GLOBALS['zippio_test_pages'] ?? [] as $page) {
    if ($page->ID === $post_id) {
      return $page;
    }
  }

  return null;
}

/**
 * @param int|WP_Post $post
 */
function get_post_status($post): string|false {
  $post_object = get_post($post);
  if (!($post_object instanceof WP_Post)) {
    return false;
  }

  return $post_object->post_status !== '' ? $post_object->post_status : 'publish';
}

function get_edit_post_link(int|WP_Post|null $post = null, string $context = 'display'): ?string {
  $post_object = get_post($post);
  if (!($post_object instanceof WP_Post)) {
    return null;
  }

  return admin_url('post.php?post='.$post_object->ID.'&action=edit');
}

function get_permalink(int|WP_Post|null $post = null, bool $leavename = false): string|false {
  $post_object = get_post($post);
  if (!($post_object instanceof WP_Post)) {
    return false;
  }

  $slug = sanitize_title($post_object->post_title);

  return home_url('/'.$slug.'/');
}

function get_page_by_title(string $page_title, string $output = OBJECT, string $post_type = 'page'): ?WP_Post {
  foreach ($GLOBALS['zippio_test_pages'] ?? [] as $page) {
    if ($page->post_title === $page_title && $page->post_type === $post_type) {
      return $page;
    }
  }

  return null;
}

/**
 * @param array<string, mixed> $postarr
 */
function wp_update_post(array $postarr, bool $wp_error = false): int|WP_Error {
  $id = (int) ($postarr['ID'] ?? 0);

  foreach ($GLOBALS['zippio_test_pages'] ?? [] as $page) {
    if ($page->ID === $id) {
      if (isset($postarr['post_content'])) {
        $page->post_content = (string) $postarr['post_content'];
      }

      return $id;
    }
  }

  if ($wp_error) {
    return new WP_Error('invalid_post', 'Post not found.');
  }

  return 0;
}

function has_shortcode(string $content, string $tag): bool {
  return str_contains($content, '['.$tag);
}

function shortcode_atts(array $pairs, mixed $atts, string $shortcode = ''): array {
  if (!is_array($atts)) {
    $atts = [];
  }

  return array_merge($pairs, $atts);
}

function is_admin(): bool {
  return (bool) ($GLOBALS['zippio_test_is_admin'] ?? false);
}

function settings_errors(string $setting = '', bool $hide = false, bool $echo = true): string {
  return '';
}

function settings_fields(string $option_group): void {
}

function zippio_test_set_is_admin(bool $is_admin): void {
  $GLOBALS['zippio_test_is_admin'] = $is_admin;
}

function zippio_test_reset_is_admin(): void {
  unset($GLOBALS['zippio_test_is_admin']);
}

function zippio_test_reset_global_post(): void {
  unset($GLOBALS['post']);
}

function zippio_test_set_global_post_content(string $content): void {
  $post = new WP_Post();
  $post->post_content = $content;
  $GLOBALS['post'] = $post;
}

function home_url(string $path = '', ?string $scheme = null): string {
  $base = $GLOBALS['zippio_test_home_url'] ?? 'https://example.com';
  $base = rtrim($base, '/');

  return $base.($path !== '' ? '/'.ltrim($path, '/') : '');
}

function site_url(string $path = '', ?string $scheme = null): string {
  return home_url($path, $scheme);
}

/**
 * @return array<string, mixed>|string|int|null|false
 */
function wp_parse_url(string $url, int $component = -1): array|string|int|null|false {
  return parse_url($url, $component);
}

function plugin_dir_path(string $file): string {
  return trailingslashit(dirname($file));
}

function plugin_dir_url(string $file): string {
  $plugin_name = basename(dirname($file));

  return 'http://localhost/wp-content/plugins/'.$plugin_name.'/';
}

function register_activation_hook(string $file, callable $callback): void {
}

function register_deactivation_hook(string $file, callable $callback): void {
}

function flush_rewrite_rules(bool $hard = true): void {
}

/** @var list<string> */
$GLOBALS['zippio_test_dbdelta_calls'] = [];

function zippio_test_reset_dbdelta(): void {
  $GLOBALS['zippio_test_dbdelta_calls'] = [];
}

/**
 * @return list<string>
 */
function zippio_test_get_dbdelta_calls(): array {
  return $GLOBALS['zippio_test_dbdelta_calls'] ?? [];
}

/**
 * @return array<string, mixed>
 */
function dbDelta(string $sql): array {
  $GLOBALS['zippio_test_dbdelta_calls'][] = $sql;

  return [];
}

/** @var array<string, int> */
$GLOBALS['zippio_test_did_actions'] = [];

function zippio_test_reset_did_actions(): void {
  $GLOBALS['zippio_test_did_actions'] = [];
}

function zippio_test_mark_action_done(string $hook): void {
  $GLOBALS['zippio_test_did_actions'][$hook] = ($GLOBALS['zippio_test_did_actions'][$hook] ?? 0) + 1;
}

function did_action(string $hook): int {
  return $GLOBALS['zippio_test_did_actions'][$hook] ?? 0;
}

/**
 * @param array<string, string> $mimes
 * @return array{ext: string, type: string}
 */
function wp_check_filetype_and_ext(string $file, string $filename, array $mimes = []): array {
  $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

  $mime_map = [
    'pdf' => 'application/pdf',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
  ];

  if ($extension === '' || !isset($mime_map[$extension])) {
    return ['ext' => '', 'type' => ''];
  }

  if (!empty($mimes)) {
    $allowed_types = array_values($mimes);
    if (!in_array($mime_map[$extension], $allowed_types, true)) {
      return ['ext' => '', 'type' => ''];
    }
  }

  return [
    'ext' => $extension,
    'type' => $mime_map[$extension],
  ];
}

final class WP_CLI {
  /** @var list<string> */
  public static array $logs = [];

  public static ?string $last_error = null;

  public static ?string $last_success = null;

  public static function error(string $message, bool $exit = true): void {
    self::$last_error = $message;
    throw new RuntimeException('WP_CLI::error: '.$message);
  }

  public static function success(string $message): void {
    self::$last_success = $message;
  }

  public static function log(string $message): void {
    self::$logs[] = $message;
  }
}

function zippio_test_reset_wp_cli(): void {
  WP_CLI::$logs = [];
  WP_CLI::$last_error = null;
  WP_CLI::$last_success = null;
}
