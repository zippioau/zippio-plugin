<?php

declare(strict_types=1);

namespace Zippio\Tests;

use ReflectionClass;

/**
 * Admin submenu registration: edit screen stays in $submenu for core access checks.
 *
 * @covers \Zippio_Admin_Menu::register_submenus
 */
final class AdminMenuRegisterSubmenusTest extends TestCase {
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

  private function menu_without_constructor(): \Zippio_Admin_Menu {
    return (new ReflectionClass(\Zippio_Admin_Menu::class))->newInstanceWithoutConstructor();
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

  public function test_register_submenus_includes_edit_form_for_admin_access_checks(): void {
    $menu = $this->menu_without_constructor();
    $parent_slug = \Zippio_Admin_Access::PAGE_FORMS;

    $menu->register_submenus();

    $submenu_slugs = array_column($GLOBALS['submenu'][$parent_slug] ?? [], 2);
    $this->assertCount(6, $submenu_slugs);
    $this->assertContains(\Zippio_Admin_Access::PAGE_FORMS, $submenu_slugs);
    $this->assertContains(\Zippio_Admin_Access::PAGE_NEW_FORM, $submenu_slugs);
    $this->assertContains(\Zippio_Admin_Access::PAGE_EDIT_FORM, $submenu_slugs);
    $this->assertContains(\Zippio_Admin_Access::PAGE_SETTINGS, $submenu_slugs);
    $this->assertContains(\Zippio_Admin_Access::PAGE_DELIVERY_FAILURES, $submenu_slugs);
    $this->assertContains(\Zippio_Admin_Access::PAGE_SETUP_WIZARD, $submenu_slugs);

    $edit_hook = get_plugin_page_hookname(
      \Zippio_Admin_Access::PAGE_EDIT_FORM,
      $parent_slug,
    );
    $this->assertNotSame('', $edit_hook);
    $this->assert_menu_method_hooked($menu, $edit_hook, 'render_edit_form_page');
  }
}
