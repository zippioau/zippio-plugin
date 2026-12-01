<?php

defined('ABSPATH') || exit;

class Zippio_Template_Sanitizer {
  /**
   * Replace template placeholders with form data values.
   */
  public static function substitute(array $data, string $template, string $context = 'servicem8'): string {
    $substitutions = self::build_substitutions($data, $context);

    return str_replace($substitutions['search'], $substitutions['replace'], $template);
  }

  /**
   * Build search/replace arrays for template substitution.
   *
   * @param array  $data    Form submission data.
   * @param string $context 'subject' for plain text, 'message' for HTML body, 'servicem8' for CRM payloads.
   * @return array{search: string[], replace: string[]}
   */
  public static function build_substitutions(array $data, string $context): array {
    $search = [];
    $replace = [];

    foreach ($data as $variable => $value) {
      if ($variable === 'files' || $variable === 'submission_upload_dir') {
        continue;
      }

      $search[] = '['.$variable.']';
      $replace[] = self::sanitize_value($value, $context);
    }

    return ['search' => $search, 'replace' => $replace];
  }

  /**
   * Validate and sanitize a customer email recipient address.
   */
  public static function sanitize_recipient(string $email): ?string {
    if (preg_match('/[\r\n]/', $email)) {
      return null;
    }

    $sanitized = sanitize_email($email);
    if ($sanitized === '' || !is_email($sanitized)) {
      return null;
    }

    if (preg_match('/[\r\n]/', $sanitized)) {
      return null;
    }

    return $sanitized;
  }

  private static function sanitize_value(mixed $value, string $context): string {
    if (is_array($value) || is_object($value)) {
      return wp_json_encode($value) ?: '';
    }

    $string_value = (string) $value;

    if ($context === 'message') {
      return wp_kses_post($string_value);
    }

    if ($context === 'servicem8') {
      return $string_value;
    }

    return sanitize_text_field($string_value);
  }
}
