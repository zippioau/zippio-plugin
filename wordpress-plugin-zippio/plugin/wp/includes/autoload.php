<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

if (!function_exists('zippio_class_map')) {
  /**
   * Class-to-file map for Zippio includes (WordPress-style filenames).
   *
   * @return array<class-string, string> Relative paths under includes/.
   */
  function zippio_class_map(): array {
    return [
      'Zippio_Admin' => 'class-admin.php',
      'Zippio_Admin_Access' => 'class-admin-access.php',
      'Zippio_Admin_Form_Controller' => 'class-admin-form-controller.php',
      'Zippio_Admin_Menu' => 'class-admin-menu.php',
      'Zippio_Admin_Notices' => 'class-admin-notices.php',
      'Zippio_Admin_Settings' => 'class-admin-settings.php',
      'Zippio_Asset_Loader' => 'class-asset-loader.php',
      'Zippio_CRM_Factory' => 'integrations/class-crm-factory.php',
      'Zippio_CRM_Handler' => 'integrations/interface-crm-handler.php',
      'Zippio_CRM_Metadata_Provider' => 'integrations/interface-crm-metadata-provider.php',
      'Zippio_Customer_Email_Handler' => 'class-customer-email-handler.php',
      'Zippio_DB_Schema' => 'class-db-schema.php',
      'Zippio_DB_Upgrader' => 'class-db-upgrader.php',
      'Zippio_Delivery_Channel' => 'integrations/interface-delivery-channel.php',
      'Zippio_Email_Handler' => 'class-email-handler.php',
      'Zippio_Field_Types_Schema' => 'generated/class-field-types-schema.php',
      'Zippio_Phone_Countries_Schema' => 'generated/class-phone-countries-schema.php',
      'Zippio_Form_Appearance' => 'class-form-appearance.php',
      'Zippio_Form_Appearance_Brand' => 'class-form-appearance-brand.php',
      'Zippio_Form_Appearance_Palette' => 'class-form-appearance-palette.php',
      'Zippio_Form_Appearance_Theme_Font' => 'class-form-appearance-theme-font.php',
      'Zippio_Form_Appearance_Presets' => 'class-form-appearance-presets.php',
      'Zippio_Form_Appearance_Renderer' => 'class-form-appearance-renderer.php',
      'Zippio_Form_Handler' => 'class-form-handler.php',
      'Zippio_Form_Repository' => 'repositories/class-form-repository.php',
      'Zippio_Form_Service' => 'class-form-service.php',
      'Zippio_Form_Validator' => 'class-form-validator.php',
      'Zippio_Places_Proxy' => 'integrations/places/class-places-proxy.php',
      'Zippio_Places_Proxy_Config' => 'integrations/places/class-places-proxy-config.php',
      'Zippio_License' => 'class-license.php',
      'Zippio_Mail_Sender' => 'class-mail-sender.php',
      'Zippio_Plugin_Activator' => 'class-plugin-activator.php',
      'Zippio_Plugin_Uninstaller' => 'class-plugin-uninstaller.php',
      'Zippio_Proxy_Install_Auth' => 'class-proxy-install-auth.php',
      'Zippio_Rate_Limiter' => 'class-rate-limiter.php',
      'Zippio_Secrets' => 'class-secrets.php',
      'Zippio_ServiceM8_Admin_Ajax' => 'class-servicem8-admin-ajax.php',
      'Zippio_ServiceM8_Admin_Notices' => 'class-servicem8-admin-notices.php',
      'Zippio_ServiceM8_Api_Client' => 'integrations/servicem8/class-servicem8-api-client.php',
      'Zippio_ServiceM8_Cache_Repository' => 'repositories/class-servicem8-cache-repository.php',
      'Zippio_ServiceM8_Cache_Sync' => 'class-servicem8-cache-sync.php',
      'Zippio_ServiceM8_Handler' => 'class-servicem8-handler.php',
      'Zippio_ServiceM8_OAuth' => 'integrations/servicem8/class-servicem8-oauth.php',
      'Zippio_ServiceM8_OAuth_Proxy_Config' => 'integrations/servicem8/class-servicem8-oauth-proxy-config.php',
      'Zippio_ServiceM8_OAuth_Config' => 'integrations/servicem8/class-servicem8-oauth-config.php',
      'Zippio_ServiceM8_OAuth_Tokens' => 'integrations/servicem8/class-servicem8-oauth-tokens.php',
      'Zippio_ServiceM8_Token_Refresher' => 'integrations/servicem8/class-servicem8-token-refresher.php',
      'Zippio_ServiceM8_Sync' => 'integrations/servicem8/class-servicem8-sync.php',
      'Zippio_Slot_Claim' => 'integrations/servicem8/class-slot-claim.php',
      'Zippio_Slot_Diary' => 'integrations/servicem8/class-slot-diary.php',
      'Zippio_Slot_List' => 'class-slot-list.php',
      'Zippio_Slot_Overlap' => 'integrations/servicem8/class-slot-overlap.php',
      'Zippio_Setup_Wizard' => 'class-setup-wizard.php',
      'Zippio_Setup_Wizard_Constants' => 'class-setup-wizard-constants.php',
      'Zippio_Settings_Sanitizer' => 'class-settings-sanitizer.php',
      'Zippio_Shortcode' => 'class-shortcode.php',
      'Zippio_Slot_Hold_Repository' => 'repositories/class-slot-hold-repository.php',
      'Zippio_Submission_Dispatcher' => 'class-submission-dispatcher.php',
      'Zippio_Submission_Delivery_Admin' => 'class-submission-delivery-admin.php',
      'Zippio_Submission_Delivery_Admin_Notices' => 'class-submission-delivery-admin-notices.php',
      'Zippio_Submission_Job_Repository' => 'repositories/class-submission-job-repository.php',
      'Zippio_Submission_Processor' => 'class-submission-processor.php',
      'Zippio_Submission_Queue' => 'class-submission-queue.php',
      'Zippio_Template_Sanitizer' => 'class-template-sanitizer.php',
    ];
  }
}

if (!function_exists('zippio_register_autoloader')) {
  /**
   * Register the Zippio class autoloader (idempotent).
   */
  function zippio_register_autoloader(): void {
    static $registered = false;

    if ($registered) {
      return;
    }

    $registered = true;

    spl_autoload_register(static function (string $class): void {
      $map = zippio_class_map();
      $relative_path = $map[$class] ?? null;

      if ($relative_path === null) {
        return;
      }

      $file = ZIPPIO_PLUGIN_DIR.'includes/'.$relative_path;

      if (is_readable($file)) {
        require_once $file;
      }
    });
  }
}
