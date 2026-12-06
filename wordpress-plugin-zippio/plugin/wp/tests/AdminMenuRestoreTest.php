<?php

declare(strict_types=1);

namespace Zippio\Tests;

use ReflectionClass;

/**
 * Freemius activation mode wipes plugin submenus; restore must re-register them.
 *
 * @covers \Zippio_Admin_Menu
 */
final class AdminMenuRestoreTest extends TestCase {
  protected function setUp(): void {
    parent::setUp();

    require_once dirname(__DIR__).'/includes/class-setup-wizard-constants.php';
    require_once dirname(__DIR__).'/includes/class-admin-access.php';
    require_once dirname(__DIR__).'/includes/class-admin-menu.php';

    zippio_test_reset_admin_menu_globals();
    zippio_test_reset_actions();
  }

  protected function tearDown(): void {
    zippio_test_reset_admin_menu_globals();
    zippio_test_reset_actions();
    parent::tearDown();
  }

  private function bind_menu_instance(\Zippio_Admin_Menu $menu): void {
    $reflection = new ReflectionClass(\Zippio_Admin_Menu::class);
    $property = $reflection->getProperty('instance');
    $property->setValue(null, $menu);
  }

  /**
   * @return list<callable>
   */
  private function hook_callbacks(string $hook): array {
    $callbacks = [];
    foreach ($GLOBALS['zippio_test_action_hooks'][$hook] ?? [] as $priority_callbacks) {
      foreach ($priority_callbacks as $callback) {
        $callbacks[] = $callback;
      }
    }

    return $callbacks;
  }

  private function assert_menu_method_hooked(
    \Zippio_Admin_Menu $menu,
    string $hook,
    string $method,
  ): void {
    $found = false;
    foreach ($this->hook_callbacks($hook) as $callback) {
      if (is_array($callback) && $callback[0] === $menu && $callback[1] === $method) {
        $found = true;
        break;
      }
    }

    $this->assertTrue($found, "Expected {$method} on hook {$hook}");
  }

  public function test_restore_admin_menu_reregisters_submenus_after_freemius_wipe(): void {
    $menu = (new ReflectionClass(\Zippio_Admin_Menu::class))->newInstanceWithoutConstructor();
    $this->bind_menu_instance($menu);

    $menu->register_submenus();

    $parent_slug = \Zippio_Admin_Access::PAGE_FORMS;
    $this->assertCount(6, $GLOBALS['submenu'][$parent_slug] ?? []);

    // Freemius override_menu_item() clears all submenu entries.
    $GLOBALS['submenu'][$parent_slug] = [];

    \Zippio_Admin_Menu::restore_admin_menu_after_freemius_override();

    $submenu_slugs = array_column($GLOBALS['submenu'][$parent_slug] ?? [], 2);
    $this->assertContains(\Zippio_Admin_Access::PAGE_FORMS, $submenu_slugs);
    $this->assertContains(\Zippio_Admin_Access::PAGE_NEW_FORM, $submenu_slugs);
    $this->assertContains(\Zippio_Admin_Access::PAGE_EDIT_FORM, $submenu_slugs);
    $this->assertContains(\Zippio_Admin_Access::PAGE_SETTINGS, $submenu_slugs);
    $this->assertContains(\Zippio_Admin_Access::PAGE_DELIVERY_FAILURES, $submenu_slugs);
    $this->assertContains(\Zippio_Admin_Access::PAGE_SETUP_WIZARD, $submenu_slugs);
  }

  public function test_restore_admin_menu_rebinds_edit_form_screen_callback(): void {
    $menu = (new ReflectionClass(\Zippio_Admin_Menu::class))->newInstanceWithoutConstructor();
    $this->bind_menu_instance($menu);

    $parent_slug = \Zippio_Admin_Access::PAGE_FORMS;

    $menu->register_submenus();

    $edit_hook = get_plugin_page_hookname(
      \Zippio_Admin_Access::PAGE_EDIT_FORM,
      $parent_slug,
    );
    remove_all_actions($edit_hook);
    $this->assertSame([], $this->hook_callbacks($edit_hook));

    $GLOBALS['submenu'][$parent_slug] = [];

    \Zippio_Admin_Menu::restore_admin_menu_after_freemius_override();

    $this->assert_menu_method_hooked($menu, $edit_hook, 'render_edit_form_page');
  }
}
