<?php

class Zippio_Plugin_Activator {
  public static function activate(): void {
    Zippio_DB_Schema::install_tables();
    update_option(
      Zippio_DB_Schema::DB_VERSION_OPTION,
      Zippio_DB_Schema::CURRENT_VERSION,
    );

    require_once ZIPPIO_PLUGIN_DIR.'includes/helpers.php';
    zippio_get_upload_temp_dir();
    zippio_schedule_orphan_upload_cleanup();
    zippio_schedule_submission_retry_cron();
    zippio_schedule_submission_retention_purge_cron();
    zippio_schedule_servicem8_token_refresh_cron();

    require_once ZIPPIO_PLUGIN_DIR.'includes/class-setup-wizard-constants.php';
    require_once ZIPPIO_PLUGIN_DIR.'includes/class-setup-wizard.php';
    Zippio_Setup_Wizard::handle_plugin_activation();

    flush_rewrite_rules();
  }
}
