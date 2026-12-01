<?php

declare(strict_types=1);

namespace Zippio\Tests;

use WP_Post;
use Zippio_Admin_Access;
use Zippio_Setup_Wizard;
use Zippio_Setup_Wizard_Constants;
use RuntimeException;

/**
 * Setup wizard quote page creation (PLUG-006 §8).
 *
 * @covers \Zippio_Setup_Wizard
 */
final class SetupWizardCreatePageTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();

    if (!defined('ZIPPIO_PLUGIN_DIR')) {
      define('ZIPPIO_PLUGIN_DIR', dirname(__DIR__).'/');
    }

    \Zippio_License::invalidate_cache();
    zippio_test_reset_fs_stub();
    zippio_test_reset_filters();
    zippio_test_reset_options();
    zippio_test_reset_transients();
    zippio_test_reset_is_admin();
    zippio_test_reset_pages();
    zippio_test_reset_user_capabilities();
    unset($GLOBALS['zippio_test_current_user_can']);
    $_GET = [];
    $_POST = [];
    $_REQUEST = [];

    \Zippio_Setup_Wizard::register_hooks();
  }

  protected function tearDown(): void {
    \Zippio_License::invalidate_cache();
    zippio_test_reset_fs_stub();
    zippio_test_reset_filters();
    zippio_test_reset_options();
    zippio_test_reset_transients();
    zippio_test_reset_is_admin();
    zippio_test_reset_pages();
    zippio_test_reset_user_capabilities();
    unset($GLOBALS['zippio_test_current_user_can']);
    unset($_GET, $_POST, $_REQUEST);
    parent::tearDown();
  }

  private function configure_core_admin_access(): void {
    zippio_test_set_option('zippio_license_ever_activated', true);
    \Zippio_License::invalidate_cache();
    $stub = new \Zippio_Test_Freemius_Stub();
    $stub->registered = false;
    zippio_test_set_fs_stub($stub);
    $GLOBALS['zippio_test_current_user_can'] = true;
    zippio_test_set_is_admin(true);
    $GLOBALS['zippio_test_verify_nonce'] = true;
  }

  private function seed_wizard_with_form(): void {
    update_option(
      Zippio_Setup_Wizard_Constants::OPTION_KEY,
      [
        'status' => Zippio_Setup_Wizard_Constants::STATUS_IN_PROGRESS,
        'current_step' => Zippio_Setup_Wizard_Constants::STEP_MAX,
        'max_step_reached' => Zippio_Setup_Wizard_Constants::STEP_MAX,
        'skipped_steps' => [],
        'form_id' => 42,
        'quote_page_id' => null,
      ],
      false,
    );
  }

  private function extract_redirect_url(RuntimeException $exception): string {
    $prefix = 'wp_redirect called in unit test: ';
    $message = $exception->getMessage();

    $this->assertStringContainsString($prefix, $message);

    return substr($message, strlen($prefix));
  }

  public function test_handle_create_quote_page_creates_published_page_with_shortcode(): void {
    $this->configure_core_admin_access();
    $this->seed_wizard_with_form();
    Zippio_Setup_Wizard::set_current_step(Zippio_Setup_Wizard_Constants::STEP_MAX);
    $_REQUEST['_wpnonce'] = wp_create_nonce(Zippio_Setup_Wizard_Constants::ADMIN_POST_CREATE_QUOTE_PAGE);

    try {
      Zippio_Setup_Wizard::handle_create_quote_page();
      $this->fail('Expected redirect after creating quote page.');
    } catch (RuntimeException $exception) {
      $redirect = $this->extract_redirect_url($exception);
      $this->assertStringContainsString('page='.Zippio_Admin_Access::PAGE_SETUP_WIZARD, $redirect);
      $this->assertStringContainsString('step='.Zippio_Setup_Wizard_Constants::STEP_MAX, $redirect);
      $this->assertStringContainsString('created=1', $redirect);
    }

    $pages = zippio_test_get_pages();
    $this->assertCount(1, $pages);
    $this->assertInstanceOf(WP_Post::class, $pages[0]);
    $this->assertSame('Get a Quote', $pages[0]->post_title);
    $this->assertSame('page', $pages[0]->post_type);
    $this->assertSame('publish', $pages[0]->post_status);
    $this->assertSame('[zippio-form id="42"]', $pages[0]->post_content);

    $quote_page_id = Zippio_Setup_Wizard::get_quote_page_id();
    $this->assertNotNull($quote_page_id);
    $this->assertSame($pages[0]->ID, $quote_page_id);
  }

  public function test_handle_create_quote_page_is_idempotent_when_quote_page_exists(): void {
    $this->configure_core_admin_access();
    $existing = zippio_test_create_page('Get a Quote', '[zippio-form id="42"]');
    update_option(
      Zippio_Setup_Wizard_Constants::OPTION_KEY,
      [
        'status' => Zippio_Setup_Wizard_Constants::STATUS_IN_PROGRESS,
        'current_step' => Zippio_Setup_Wizard_Constants::STEP_MAX,
        'max_step_reached' => Zippio_Setup_Wizard_Constants::STEP_MAX,
        'skipped_steps' => [],
        'form_id' => 42,
        'quote_page_id' => $existing->ID,
      ],
      false,
    );
    $_REQUEST['_wpnonce'] = wp_create_nonce(Zippio_Setup_Wizard_Constants::ADMIN_POST_CREATE_QUOTE_PAGE);

    try {
      Zippio_Setup_Wizard::handle_create_quote_page();
    } catch (RuntimeException $exception) {
      $redirect = $this->extract_redirect_url($exception);
      $this->assertStringContainsString('created=1', $redirect);
    }

    $this->assertCount(1, zippio_test_get_pages());
    $this->assertSame($existing->ID, Zippio_Setup_Wizard::get_quote_page_id());
    $this->assertNull(zippio_test_get_last_wp_insert_post());
  }

  public function test_handle_create_quote_page_requires_publish_pages_capability(): void {
    $this->configure_core_admin_access();
    zippio_test_set_user_capability('publish_pages', false);
    $this->seed_wizard_with_form();
    $_REQUEST['_wpnonce'] = wp_create_nonce(Zippio_Setup_Wizard_Constants::ADMIN_POST_CREATE_QUOTE_PAGE);

    try {
      Zippio_Setup_Wizard::handle_create_quote_page();
      $this->fail('Expected wp_die when user cannot publish pages.');
    } catch (RuntimeException $exception) {
      $this->assertStringContainsString('publish pages', strtolower($exception->getMessage()));
    }

    $this->assertSame([], zippio_test_get_pages());
  }

  public function test_handle_create_quote_page_requires_saved_form_id(): void {
    $this->configure_core_admin_access();
    update_option(
      Zippio_Setup_Wizard_Constants::OPTION_KEY,
      [
        'status' => Zippio_Setup_Wizard_Constants::STATUS_IN_PROGRESS,
        'current_step' => Zippio_Setup_Wizard_Constants::STEP_MAX,
        'skipped_steps' => [],
        'form_id' => null,
      ],
      false,
    );
    $_REQUEST['_wpnonce'] = wp_create_nonce(Zippio_Setup_Wizard_Constants::ADMIN_POST_CREATE_QUOTE_PAGE);

    try {
      Zippio_Setup_Wizard::handle_create_quote_page();
      $this->fail('Expected wp_die when form_id is missing.');
    } catch (RuntimeException $exception) {
      $this->assertStringContainsString('form', strtolower($exception->getMessage()));
    }
  }

  public function test_handle_create_quote_page_blocked_when_wizard_completed(): void {
    $this->configure_core_admin_access();
    $this->seed_wizard_with_form();
    Zippio_Setup_Wizard::complete_wizard();
    $_REQUEST['_wpnonce'] = wp_create_nonce(Zippio_Setup_Wizard_Constants::ADMIN_POST_CREATE_QUOTE_PAGE);

    try {
      Zippio_Setup_Wizard::handle_create_quote_page();
      $this->fail('Expected wp_die when wizard is completed.');
    } catch (RuntimeException $exception) {
      $this->assertStringContainsString('not active', strtolower($exception->getMessage()));
    }

    $this->assertSame([], zippio_test_get_pages());
  }

  public function test_quote_page_title_filter_applies_on_create(): void {
    $this->configure_core_admin_access();
    $this->seed_wizard_with_form();
    add_filter('zippio_setup_wizard_quote_page_title', static fn (): string => 'Request a Quote');
    $_REQUEST['_wpnonce'] = wp_create_nonce(Zippio_Setup_Wizard_Constants::ADMIN_POST_CREATE_QUOTE_PAGE);

    try {
      Zippio_Setup_Wizard::handle_create_quote_page();
    } catch (RuntimeException) {
      // Expected redirect.
    }

    $insert = zippio_test_get_last_wp_insert_post();
    $this->assertIsArray($insert);
    $this->assertSame('Request a Quote', $insert['post_title'] ?? null);
    $this->assertSame('Request a Quote', zippio_test_get_pages()[0]->post_title);
  }

  public function test_get_quote_page_admin_links_returns_null_when_page_is_trashed(): void {
    $this->configure_core_admin_access();
    $page = zippio_test_create_page('Get a Quote');
    $page->post_status = 'trash';
    Zippio_Setup_Wizard::set_quote_page_id($page->ID);

    $this->assertNull(Zippio_Setup_Wizard::get_quote_page_admin_links());
  }

  public function test_get_quote_page_admin_links_returns_edit_and_view_urls(): void {
    $this->configure_core_admin_access();
    $page = zippio_test_create_page('Get a Quote');
    Zippio_Setup_Wizard::set_quote_page_id($page->ID);

    $links = Zippio_Setup_Wizard::get_quote_page_admin_links();
    $this->assertIsArray($links);
    $this->assertStringContainsString('post='.$page->ID, $links['edit']);
    $this->assertStringContainsString('get-a-quote', $links['view']);
  }
}
