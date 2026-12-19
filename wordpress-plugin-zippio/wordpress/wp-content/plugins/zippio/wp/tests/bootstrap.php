<?php

declare(strict_types=1);

/**
 * PHPUnit bootstrap — WordPress stubs + plugin includes (no Composer, no full WP).
 */

$plugin_root = dirname(__DIR__);

if (!defined('ABSPATH')) {
  define('ABSPATH', $plugin_root.'/');
}

require_once __DIR__.'/stubs/wordpress.php';
require_once __DIR__.'/stubs/freemius.php';

zippio_test_reset_wpdb();

if (!defined('ZIPPIO_ENCRYPTION_KEY')) {
  define('ZIPPIO_ENCRYPTION_KEY', 'zippio-test-encryption-key');
}

if (!defined('ZIPPIO_MIN_WORDPRESS_VERSION')) {
  define('ZIPPIO_MIN_WORDPRESS_VERSION', '6.7.2');
}

if (!defined('ZIPPIO_MIN_PHP_VERSION')) {
  define('ZIPPIO_MIN_PHP_VERSION', '8.2');
}

require_once $plugin_root.'/includes/helpers.php';
require_once $plugin_root.'/includes/class-setup-wizard-constants.php';
require_once $plugin_root.'/includes/class-admin-access.php';
require_once $plugin_root.'/includes/generated/class-field-types-schema.php';
require_once $plugin_root.'/includes/generated/class-phone-countries-schema.php';
require_once $plugin_root.'/includes/class-license.php';
require_once $plugin_root.'/includes/class-proxy-install-auth.php';
require_once $plugin_root.'/includes/class-form-validator.php';
require_once $plugin_root.'/includes/class-template-sanitizer.php';
require_once $plugin_root.'/includes/class-secrets.php';
require_once $plugin_root.'/includes/integrations/servicem8/class-servicem8-oauth-tokens.php';
require_once $plugin_root.'/includes/integrations/servicem8/class-servicem8-oauth-config.php';
require_once $plugin_root.'/includes/integrations/servicem8/class-servicem8-oauth-proxy-config.php';
require_once $plugin_root.'/includes/integrations/servicem8/class-servicem8-token-refresher.php';
require_once $plugin_root.'/includes/class-settings-sanitizer.php';
require_once $plugin_root.'/includes/class-form-appearance-presets.php';
require_once $plugin_root.'/includes/class-form-appearance-brand.php';
require_once $plugin_root.'/includes/class-form-appearance-palette.php';
require_once $plugin_root.'/includes/class-form-appearance-theme-font.php';
require_once $plugin_root.'/includes/class-form-appearance.php';
require_once $plugin_root.'/includes/class-rate-limiter.php';
require_once $plugin_root.'/includes/integrations/interface-crm-handler.php';
require_once $plugin_root.'/includes/integrations/interface-crm-metadata-provider.php';
require_once $plugin_root.'/includes/integrations/interface-delivery-channel.php';
require_once $plugin_root.'/includes/integrations/servicem8/class-servicem8-api-client.php';
require_once $plugin_root.'/includes/integrations/servicem8/class-slot-overlap.php';
require_once $plugin_root.'/includes/integrations/servicem8/class-slot-diary.php';
require_once $plugin_root.'/includes/integrations/servicem8/class-slot-claim.php';
require_once $plugin_root.'/includes/integrations/servicem8/class-servicem8-sync.php';
require_once $plugin_root.'/includes/integrations/class-crm-factory.php';
require_once $plugin_root.'/includes/class-servicem8-handler.php';
require_once $plugin_root.'/includes/repositories/class-submission-job-repository.php';
require_once $plugin_root.'/includes/repositories/class-slot-hold-repository.php';
require_once $plugin_root.'/includes/class-submission-dispatcher.php';
require_once $plugin_root.'/includes/class-submission-queue.php';
require_once $plugin_root.'/includes/class-submission-processor.php';
require_once $plugin_root.'/includes/class-servicem8-admin-ajax.php';
require_once $plugin_root.'/includes/class-servicem8-cache-sync.php';
require_once $plugin_root.'/includes/class-admin-settings.php';
require_once $plugin_root.'/includes/repositories/class-form-repository.php';
require_once $plugin_root.'/includes/repositories/class-servicem8-cache-repository.php';
require_once $plugin_root.'/includes/class-mail-sender.php';
require_once $plugin_root.'/includes/class-email-handler.php';
require_once $plugin_root.'/includes/class-customer-email-handler.php';
require_once $plugin_root.'/includes/class-form-handler.php';
require_once $plugin_root.'/includes/class-asset-loader.php';
require_once $plugin_root.'/includes/class-setup-wizard.php';
require_once $plugin_root.'/includes/class-zia-chat.php';

require_once __DIR__.'/TestCase.php';
require_once __DIR__.'/support/proxy-install-auth-test-helpers.php';
require_once __DIR__.'/support/CrmHandlerSpy.php';
require_once __DIR__.'/support/ServiceM8ApiClientFake.php';

zippio_test_snapshot_compiled_asset_manifests($plugin_root);

register_shutdown_function(static function () use ($plugin_root): void {
  zippio_test_restore_compiled_asset_manifests($plugin_root);
});
