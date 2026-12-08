<?php

if (!defined('WP_UNINSTALL_PLUGIN')) {
  exit;
}

require_once __DIR__.'/zippio.php';

if (class_exists('Freemius')) {
  add_action('uninstall_'.WP_UNINSTALL_PLUGIN, ['Freemius', '_uninstall_plugin_hook']);
  do_action('uninstall_'.WP_UNINSTALL_PLUGIN);
}

Zippio_Plugin_Uninstaller::uninstall();