<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_Form_Repository;

/**
 * @covers \Zippio_Form_Repository
 */
final class FormRepositoryTest extends TestCase {
  private Zippio_Form_Repository $repository;

  protected function setUp(): void {
    parent::setUp();
    zippio_test_reset_wpdb();
    $this->repository = new Zippio_Form_Repository();
  }

  protected function tearDown(): void {
    zippio_test_reset_wpdb();
    parent::tearDown();
  }

  public function test_insert_and_find_by_id_round_trip(): void {
    $id = $this->repository->insert([
      'name' => 'Contact Form',
      'fields' => '[]',
      'email' => '{}',
      'customer_email' => '{}',
      'servicem8' => '{}',
    ]);

    $this->assertIsInt($id);
    $form = $this->repository->find_by_id($id);

    $this->assertNotNull($form);
    $this->assertSame('Contact Form', $form['name']);
  }

  public function test_update_changes_existing_form(): void {
    $id = $this->repository->insert(['name' => 'Old Name']);

    $this->assertTrue($this->repository->update($id, ['name' => 'New Name']));

    $form = $this->repository->find_by_id($id);
    $this->assertNotNull($form);
    $this->assertSame('New Name', $form['name']);
  }

  public function test_delete_removes_form(): void {
    $id = $this->repository->insert(['name' => 'Temporary']);

    $this->assertTrue($this->repository->delete($id));
    $this->assertNull($this->repository->find_by_id($id));
  }

  public function test_find_all_returns_inserted_forms(): void {
    $this->repository->insert(['name' => 'Form A']);
    $this->repository->insert(['name' => 'Form B']);

    $forms = $this->repository->find_all();

    $this->assertCount(2, $forms);
  }

  public function test_insert_returns_false_when_record_empty(): void {
    $this->assertFalse($this->repository->insert([]));
  }

  public function test_insert_and_find_by_id_round_trip_includes_appearance(): void {
    $appearance = wp_json_encode([
      'theme' => 'minimal',
      'styles' => [
        'textColor' => '#111111',
      ],
    ]);

    $id = $this->repository->insert([
      'name' => 'Styled Form',
      'fields' => '[]',
      'email' => '{}',
      'customer_email' => '{}',
      'servicem8' => '{}',
      'appearance' => $appearance,
    ]);

    $form = $this->repository->find_by_id($id);

    $this->assertNotNull($form);
    $this->assertSame($appearance, $form['appearance']);
  }

  public function test_update_changes_appearance_column(): void {
    $id = $this->repository->insert([
      'name' => 'Styled Form',
      'appearance' => wp_json_encode(['theme' => 'minimal']),
    ]);

    $updated = wp_json_encode(['theme' => 'minimal']);

    $this->assertTrue($this->repository->update($id, ['appearance' => $updated]));

    $form = $this->repository->find_by_id($id);
    $this->assertNotNull($form);
    $this->assertSame($updated, $form['appearance']);
  }

  public function test_find_all_includes_appearance_column(): void {
    $appearance = wp_json_encode(['theme' => 'custom']);

    $this->repository->insert([
      'name' => 'Classic Form',
      'appearance' => $appearance,
    ]);

    $forms = $this->repository->find_all();

    $this->assertCount(1, $forms);
    $this->assertSame($appearance, $forms[0]['appearance']);
  }

  public function test_insert_casts_null_appearance_to_empty_string(): void {
    $id = $this->repository->insert([
      'name' => 'No Style Form',
      'appearance' => null,
    ]);

    $form = $this->repository->find_by_id($id);

    $this->assertNotNull($form);
    $this->assertSame('', $form['appearance']);
  }
}
