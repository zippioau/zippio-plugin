<?php
/**
 * Plugin Name:       Zippio
 * Description:       A plugin to create forms that send data to email and CRM systems
 * Version:           1.0.8
 * Requires at least: 6.7.2
 * Tested up to:      7.2
 * Requires PHP:      8.2
 * Author:            Justin Butler
 * Author URI:        mailto:justinjbutler@hotmail.com
 * License:           GPL v2 or later
 * Text Domain: zippio
 *
 * @package Zippio
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

if (!defined('ZIPPIO_VERSION')) {
  define('ZIPPIO_VERSION', '1.0.8');
}
if (!defined('ZIPPIO_MIN_WORDPRESS_VERSION')) {
  define('ZIPPIO_MIN_WORDPRESS_VERSION', '6.7.2');
}
if (!defined('ZIPPIO_MIN_PHP_VERSION')) {
  define('ZIPPIO_MIN_PHP_VERSION', '8.2');
}
define('ZIPPIO_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('ZIPPIO_PLUGIN_URL', plugin_dir_url(__FILE__));
define('ZIPPIO_PLUGIN_FILE', __FILE__);
/** Run after Freemius admin_menu (WP_FS__LOWEST_PRIORITY = 999999999). */
define('ZIPPIO_FS_MENU_RESTORE_PRIORITY', 1000000000);

if (!defined('WORDPRESS_ENV')) {
  $zippio_wordpress_env = getenv('WORDPRESS_ENV');
  define(
    'WORDPRESS_ENV',
    ($zippio_wordpress_env !== false && $zippio_wordpress_env !== '')
      ? $zippio_wordpress_env
      : '',
  );
}

require_once ZIPPIO_PLUGIN_DIR.'includes/freemius-product-config.php';
require_once ZIPPIO_PLUGIN_DIR.'includes/proxy-product-config.php';

$zippio_fs_defaults = zippio_freemius_product_defaults();
$zippio_proxy_defaults = zippio_proxy_product_defaults();

if (!defined('ZIPPIO_FS_ID')) {
  $zippio_fs_id = getenv('ZIPPIO_FS_ID');
  define(
    'ZIPPIO_FS_ID',
    ($zippio_fs_id !== false && $zippio_fs_id !== '')
      ? (int) $zippio_fs_id
      : (int) $zippio_fs_defaults['id'],
  );
}

if (!defined('ZIPPIO_FS_PUBLIC_KEY')) {
  $zippio_fs_public_key = getenv('ZIPPIO_FS_PUBLIC_KEY');
  define(
    'ZIPPIO_FS_PUBLIC_KEY',
    ($zippio_fs_public_key !== false && $zippio_fs_public_key !== '')
      ? $zippio_fs_public_key
      : $zippio_fs_defaults['public_key'],
  );
}

if (!defined('ZIPPIO_FS_SLUG')) {
  $zippio_fs_slug = getenv('ZIPPIO_FS_SLUG');
  define(
    'ZIPPIO_FS_SLUG',
    ($zippio_fs_slug !== false && $zippio_fs_slug !== '')
      ? $zippio_fs_slug
      : $zippio_fs_defaults['slug'],
  );
}

if (!defined('ZIPPIO_FS_WP_ORG_GATEKEEPER')) {
  $zippio_fs_wp_org_gatekeeper = getenv('ZIPPIO_FS_WP_ORG_GATEKEEPER');
  define(
    'ZIPPIO_FS_WP_ORG_GATEKEEPER',
    ($zippio_fs_wp_org_gatekeeper !== false && $zippio_fs_wp_org_gatekeeper !== '')
      ? $zippio_fs_wp_org_gatekeeper
      : $zippio_fs_defaults['wp_org_gatekeeper'],
  );
}

if (!defined('ZIPPIO_FS_SECRET_KEY')) {
  $zippio_fs_secret_key = getenv('ZIPPIO_FS_SECRET_KEY');
  define(
    'ZIPPIO_FS_SECRET_KEY',
    ($zippio_fs_secret_key !== false && $zippio_fs_secret_key !== '')
      ? $zippio_fs_secret_key
      : '',
  );
}

if (!defined('WP_FS__DEV_MODE')) {
  $wp_fs_dev_mode = getenv('WP_FS__DEV_MODE');
  define(
    'WP_FS__DEV_MODE',
    $wp_fs_dev_mode !== false
      && $wp_fs_dev_mode !== ''
      && filter_var($wp_fs_dev_mode, FILTER_VALIDATE_BOOLEAN),
  );
}

if (!defined('ZIPPIO_ENCRYPTION_KEY')) {
  $zippio_encryption_key = getenv('ZIPPIO_ENCRYPTION_KEY');
  define(
    'ZIPPIO_ENCRYPTION_KEY',
    ($zippio_encryption_key !== false && $zippio_encryption_key !== '')
      ? $zippio_encryption_key
      : '',
  );
}

if (!defined('ZIPPIO_INSTALL_CHECKOUT_URL')) {
  $zippio_install_checkout_url = getenv('ZIPPIO_INSTALL_CHECKOUT_URL');
  $zippio_install_checkout_url_trimmed = is_string($zippio_install_checkout_url)
    ? trim($zippio_install_checkout_url)
    : '';
  define(
    'ZIPPIO_INSTALL_CHECKOUT_URL',
    ($zippio_install_checkout_url !== false && $zippio_install_checkout_url_trimmed !== '')
      ? $zippio_install_checkout_url_trimmed
      : $zippio_proxy_defaults['install_checkout_url'],
  );
}

if (!defined('ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL')) {
  $zippio_servicem8_oauth_proxy_base_url = getenv('ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL');
  define(
    'ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL',
    ($zippio_servicem8_oauth_proxy_base_url !== false && $zippio_servicem8_oauth_proxy_base_url !== '')
      ? $zippio_servicem8_oauth_proxy_base_url
      : $zippio_proxy_defaults['servicem8_oauth_proxy_base_url'],
  );
}

if (!defined('ZIPPIO_PLACES_PROXY_URL')) {
  $zippio_places_proxy_url = getenv('ZIPPIO_PLACES_PROXY_URL');
  define(
    'ZIPPIO_PLACES_PROXY_URL',
    ($zippio_places_proxy_url !== false && $zippio_places_proxy_url !== '')
      ? $zippio_places_proxy_url
      : $zippio_proxy_defaults['places_proxy_url'],
  );
}

if (!defined('ZIPPIO_ZIA_PROXY_BASE_URL')) {
  $zippio_zia_proxy_base_url = getenv('ZIPPIO_ZIA_PROXY_BASE_URL');
  define(
    'ZIPPIO_ZIA_PROXY_BASE_URL',
    ($zippio_zia_proxy_base_url !== false && $zippio_zia_proxy_base_url !== '')
      ? $zippio_zia_proxy_base_url
      : $zippio_proxy_defaults['zia_proxy_base_url'],
  );
}

if (!function_exists('zippio_fs_is_configured')) {
  /**
   * Whether Freemius product credentials are set for SDK initialization.
   */
  function zippio_fs_is_configured(): bool {
    return ZIPPIO_FS_ID !== 0
      && ZIPPIO_FS_PUBLIC_KEY !== ''
      && ZIPPIO_FS_PUBLIC_KEY !== 'pk_PLACEHOLDER';
  }
}

if (!function_exists('zippio_fs_register_unconfigured_notice')) {
  /**
   * Warn admins when Freemius credentials are missing (local dev / Docker).
   */
  function zippio_fs_register_unconfigured_notice(): void {
    static $registered = false;

    if ($registered || !function_exists('add_action')) {
      return;
    }

    $registered = true;

    add_action('admin_notices', static function (): void {
      if (!function_exists('current_user_can') || !current_user_can('manage_options')) {
        return;
      }

      echo '<div class="notice notice-warning"><p>';
      echo esc_html__(
        'Zippio: Freemius licensing is not configured. Premium integrations are disabled until ZIPPIO_FS_ID and ZIPPIO_FS_PUBLIC_KEY are set.',
        'zippio',
      );
      echo '</p></div>';
    });
  }
}

if (!function_exists('zippio_fs')) {
  /**
   * Freemius SDK accessor for Zippio.
   *
   * @return Freemius|null
   */
  function zippio_fs() {
    global $zippio_fs;

    if (!isset($zippio_fs)) {
      if (!zippio_fs_is_configured()) {
        if (defined('WP_DEBUG') && WP_DEBUG) {
          error_log(
            'Zippio: Freemius credentials are not configured. Define ZIPPIO_FS_ID and ZIPPIO_FS_PUBLIC_KEY for production.',
          );
        }

        zippio_fs_register_unconfigured_notice();
        $zippio_fs = null;
      } else {
        if (!defined('ZIPPIO_FS_SKIP_SDK') || !ZIPPIO_FS_SKIP_SDK) {
          $sdk_path = ZIPPIO_PLUGIN_DIR.'freemius/start.php';
          if (!file_exists($sdk_path)) {
            $zippio_fs = null;

            return null;
          }

          require_once $sdk_path;
        }

        // Freemius FS_Plugin_Updater handles automatic updates (no custom update checker).
        // has_premium_version + is_org_compliant false => releases distributed via Freemius only.
        $fs_config = [
          'id' => ZIPPIO_FS_ID,
          'slug' => ZIPPIO_FS_SLUG,
          'premium_slug' => ZIPPIO_FS_SLUG,
          'type' => 'plugin',
          'public_key' => ZIPPIO_FS_PUBLIC_KEY,
          'is_premium' => true,
          'is_premium_only' => true,
          'has_addons' => false,
          'has_paid_plans' => true,
          'has_premium_version' => true,
          'is_org_compliant' => false,
          'menu' => [
            'slug' => 'zippio',
            'first-path' => 'admin.php?page=zippio',
            'parent' => [
              'slug' => 'zippio',
            ],
            'account' => true,
            'pricing' => true,
            'contact' => false,
            'support' => false,
            'addons' => false,
            'affiliation' => false,
          ],
          'trial' => zippio_freemius_product_defaults()['trial'],
        ];

        if (ZIPPIO_FS_WP_ORG_GATEKEEPER !== '') {
          $fs_config['wp_org_gatekeeper'] = ZIPPIO_FS_WP_ORG_GATEKEEPER;
        }

        if (defined('WP_FS__DEV_MODE') && WP_FS__DEV_MODE && ZIPPIO_FS_SECRET_KEY !== '') {
          $fs_config['secret_key'] = ZIPPIO_FS_SECRET_KEY;
        }

        $fs_instance = fs_dynamic_init($fs_config);
        $zippio_fs = is_object($fs_instance) ? $fs_instance : null;
      }
    }

    return $zippio_fs;
  }
}

if (!function_exists('zippio_fs_clear_require_license_activation')) {
  /**
   * Clear Freemius SDK activation lock so returning users keep admin access.
   *
   * Freemius stores this flag in private SDK storage; reflection is the only
   * supported escape hatch used when flexible licensing keeps the plugin loaded.
   */
  function zippio_fs_clear_require_license_activation(object $fs): void {
    if (!Zippio_License::can_access_core_features()) {
      return;
    }

    try {
      $reflection = new ReflectionObject($fs);
      if (!$reflection->hasProperty('_storage')) {
        return;
      }

      $storage_property = $reflection->getProperty('_storage');
      $storage = $storage_property->getValue($fs);

      if (!is_object($storage) || !property_exists($storage, 'require_license_activation')) {
        return;
      }

      $storage->require_license_activation = false;
    } catch (ReflectionException) {
      return;
    }
  }
}

if (!function_exists('zippio_fs_restore_plugin_admin_pages')) {
  /**
   * Re-bind Zippio admin page callbacks after Freemius activation override.
   */
  function zippio_fs_restore_plugin_admin_pages(): void {
    if (!Zippio_License::can_access_core_features()) {
      return;
    }

    $fs = zippio_fs();
    if (!is_object($fs)) {
      return;
    }

    if (method_exists($fs, 'is_activation_mode') && $fs->is_activation_mode()) {
      if (method_exists($fs, '_connect_page_render')) {
        $pages = [
          Zippio_Admin_Access::PAGE_FORMS,
          Zippio_Admin_Access::PAGE_NEW_FORM,
          Zippio_Admin_Access::PAGE_EDIT_FORM,
          Zippio_Admin_Access::PAGE_SETTINGS,
          Zippio_Admin_Access::PAGE_SETUP_WIZARD,
        ];

        foreach ($pages as $page_slug) {
          $hook = get_plugin_page_hookname($page_slug, Zippio_Admin_Access::PAGE_FORMS);
          if (is_string($hook) && $hook !== '') {
            remove_action($hook, [$fs, '_connect_page_render']);
          }
        }
      }

      Zippio_Admin_Menu::restore_admin_menu_after_freemius_override();
    }

    zippio_fs_register_freemius_account_submenu($fs);
  }
}

if (!function_exists('zippio_fs_register_freemius_account_submenu')) {
  /**
   * Freemius skips Account submenu in activation mode; register it for renew/reactivate links.
   */
  function zippio_fs_register_freemius_account_submenu(object $fs): void {
    if (!Zippio_License::can_access_core_features()) {
      return;
    }

    if (!method_exists($fs, 'is_registered') || !$fs->is_registered()) {
      return;
    }

    if (!method_exists($fs, 'get_account_url') || !method_exists($fs, '_account_page_render')) {
      return;
    }

    $account_url = $fs->get_account_url();
    if (!is_string($account_url) || $account_url === '') {
      return;
    }

    $account_page = zippio_parse_admin_page_slug($account_url);
    $parent_slug = Zippio_Admin_Access::PAGE_FORMS;

    if ($account_page === '' || zippio_is_admin_submenu_registered($parent_slug, $account_page)) {
      return;
    }

    add_submenu_page(
      $parent_slug,
      __('Account', 'zippio'),
      __('Account', 'zippio'),
      'manage_options',
      $account_page,
      [$fs, '_account_page_render'],
    );

    if (method_exists($fs, '_account_page_load')) {
      $hook = get_plugin_page_hookname($account_page, $parent_slug);
      if (is_string($hook) && $hook !== '') {
        add_action('load-'.$hook, [$fs, '_account_page_load']);
      }
    }
  }
}

if (!function_exists('zippio_fs_register_flexible_licensing_hooks')) {
  /**
   * Configure Freemius SDK for flexible licensing (is_block_features: false).
   *
   * Dashboard plan must disable feature blocking so expired licenses keep plugin
   * admin reachable. Zippio_License still gates address autocomplete and ServiceM8.
   */
  function zippio_fs_register_flexible_licensing_hooks(): void {
    $fs = zippio_fs();
    if (!is_object($fs) || !method_exists($fs, 'add_filter')) {
      return;
    }

    $fs->add_filter(
      'redirect_on_activation',
      static function (bool $redirect): bool {
        if (Zippio_License::can_access_core_features()) {
          return false;
        }

        return $redirect;
      },
    );

    $fs->add_action(
      'before_admin_menu_init',
      static function () use ($fs): void {
        zippio_fs_clear_require_license_activation($fs);
      },
    );

    $fs->add_action(
      'after_license_deactivation',
      static function () use ($fs): void {
        zippio_fs_clear_require_license_activation($fs);
      },
    );

    add_action('admin_init', static function () use ($fs): void {
      if (!Zippio_License::can_access_core_features()) {
        return;
      }

      zippio_fs_clear_require_license_activation($fs);
    }, 1);

    add_action(
      'admin_menu',
      'zippio_fs_restore_plugin_admin_pages',
      ZIPPIO_FS_MENU_RESTORE_PRIORITY,
    );
  }
}

require_once ZIPPIO_PLUGIN_DIR.'includes/class-proxy-install-auth.php';
require_once ZIPPIO_PLUGIN_DIR.'includes/autoload.php';
zippio_register_autoloader();

if (!function_exists('zippio_bootstrap_plugin')) {
  /**
   * Run one-time plugin bootstrap (hooks, Freemius).
   */
  function zippio_bootstrap_plugin(): void {
    static $bootstrapped = false;

    if ($bootstrapped) {
      return;
    }

    $bootstrapped = true;

    Zippio_Plugin_Uninstaller::register_hook();
    Zippio_License::register_hooks();
    add_action('zippio_fs_loaded', 'zippio_fs_register_flexible_licensing_hooks');
    zippio_fs();
    do_action('zippio_fs_loaded');
  }
}

zippio_bootstrap_plugin();

/**
 * Main Zippio class
 */
class Zippio {
  public function __construct() {
    add_action('init', [$this, 'init']);
    register_activation_hook(__FILE__, [Zippio_Plugin_Activator::class, 'activate']);
    register_deactivation_hook(__FILE__, [$this, 'deactivate']);
  }

  public function init() {
    $this->load_dependencies();
    $this->init_hooks();
  }

  private function load_dependencies() {
    require_once ZIPPIO_PLUGIN_DIR.'includes/helpers.php';
  }

  private function init_hooks() {
    Zippio_Submission_Queue::register();
    Zippio_Submission_Processor::register();
    Zippio_ServiceM8_Token_Refresher::register();
    zippio_schedule_orphan_upload_cleanup();
    add_action('zippio_cleanup_orphan_uploads', 'zippio_cleanup_orphan_upload_dirs');

    new Zippio_Admin();
    new Zippio_Form_Handler();
    new Zippio_Slot_List();
    new Zippio_Shortcode();
    new Zippio_ServiceM8_Admin_Ajax();
    new Zippio_Places_Proxy();

    $assets = Zippio_Asset_Loader::instance();
    add_action('wp_enqueue_scripts', [$assets, 'maybe_enqueue_public']);
    add_action('admin_enqueue_scripts', [$assets, 'enqueue_admin']);
    add_filter('script_loader_tag', [$assets, 'add_module_type'], 10, 3);
  }

  public function deactivate() {
    $timestamp = wp_next_scheduled('zippio_cleanup_orphan_uploads');
    if ($timestamp !== false) {
      wp_unschedule_event($timestamp, 'zippio_cleanup_orphan_uploads');
    }

    $retry_timestamp = wp_next_scheduled(Zippio_Submission_Queue::RETRY_CRON_HOOK);
    if ($retry_timestamp !== false) {
      wp_unschedule_event($retry_timestamp, Zippio_Submission_Queue::RETRY_CRON_HOOK);
    }

    $purge_timestamp = wp_next_scheduled(Zippio_Submission_Queue::RETENTION_CRON_HOOK);
    if ($purge_timestamp !== false) {
      wp_unschedule_event($purge_timestamp, Zippio_Submission_Queue::RETENTION_CRON_HOOK);
    }

    Zippio_ServiceM8_Token_Refresher::unschedule_refresh();

    flush_rewrite_rules();
  }
}

new Zippio();
