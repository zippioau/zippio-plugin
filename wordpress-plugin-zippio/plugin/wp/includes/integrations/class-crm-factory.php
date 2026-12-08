<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

/**
 * Creates CRM handlers for forms based on enabled integrations.
 */
class Zippio_CRM_Factory {
  /**
   * @var array<string, callable(array): ?Zippio_CRM_Handler>
   */
  private static array $registry = [
    'servicem8' => [self::class, 'create_servicem8_handler'],
  ];

  /**
   * @param callable(array): ?Zippio_CRM_Handler $factory
   */
  public static function register(string $integration_key, callable $factory): void {
    self::$registry[$integration_key] = $factory;
  }

  /**
   * @param array<string, mixed> $form Form row from the repository.
   */
  public static function create_for_form(array $form): ?Zippio_CRM_Handler {
    foreach (self::$registry as $integration_key => $factory) {
      if ($integration_key === 'servicem8' && !Zippio_License::can_use_servicem8()) {
        continue;
      }

      $config = self::decode_integration_config($form[$integration_key] ?? null);
      if (!self::is_integration_enabled($config)) {
        continue;
      }

      $handler = $factory($form);
      if ($handler instanceof Zippio_CRM_Handler) {
        return $handler;
      }
    }

    return null;
  }

  public static function create_servicem8_client(): Zippio_ServiceM8_Api_Client {
    $tokens = new Zippio_ServiceM8_OAuth_Tokens();
    if ($tokens->get_refresh_token() !== '') {
      return new Zippio_ServiceM8_Api_Client('', new Zippio_ServiceM8_Token_Refresher());
    }

    return new Zippio_ServiceM8_Api_Client('');
  }

  /**
   * @param array<string, mixed> $form
   */
  public static function create_servicem8_handler(array $form): Zippio_ServiceM8_Handler {
    return new Zippio_ServiceM8_Handler(self::create_servicem8_client());
  }

  public static function create_metadata_provider(string $integration_key = 'servicem8'): ?Zippio_CRM_Metadata_Provider {
    if ($integration_key !== 'servicem8' || !Zippio_License::can_use_servicem8()) {
      return null;
    }

    $factory = self::$registry[$integration_key] ?? null;
    if ($factory === null) {
      return null;
    }

    $handler = $factory([]);
    if ($handler instanceof Zippio_CRM_Metadata_Provider) {
      return $handler;
    }

    return null;
  }

  /**
   * @return array<string, mixed>|null
   */
  private static function decode_integration_config(mixed $config): ?array {
    if (is_array($config)) {
      return $config;
    }

    if (!is_string($config) || $config === '') {
      return null;
    }

    $decoded = json_decode($config, true);

    return is_array($decoded) ? $decoded : null;
  }

  /**
   * @param array<string, mixed>|null $config
   */
  private static function is_integration_enabled(?array $config): bool {
    return !empty($config) && ($config['enabled'] ?? false) === true;
  }
}
