<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_Setup_Wizard_Constants;

/**
 * @covers \Zippio_Setup_Wizard_Constants
 */
final class SetupWizardConstantsTest extends TestCase {
  public function test_step_count_min_and_max_are_consistent(): void {
    $this->assertSame(11, Zippio_Setup_Wizard_Constants::STEP_COUNT);
    $this->assertSame(1, Zippio_Setup_Wizard_Constants::STEP_MIN);
    $this->assertSame(Zippio_Setup_Wizard_Constants::STEP_COUNT, Zippio_Setup_Wizard_Constants::STEP_MAX);
  }

  public function test_admin_page_slug(): void {
    $this->assertSame('zippio-setup', Zippio_Setup_Wizard_Constants::ADMIN_PAGE_SLUG);
  }

  public function test_status_values_lists_all_status_constants(): void {
    $this->assertSame(
      [
        Zippio_Setup_Wizard_Constants::STATUS_PENDING,
        Zippio_Setup_Wizard_Constants::STATUS_IN_PROGRESS,
        Zippio_Setup_Wizard_Constants::STATUS_COMPLETED,
        Zippio_Setup_Wizard_Constants::STATUS_DISMISSED,
      ],
      Zippio_Setup_Wizard_Constants::status_values()
    );
    $this->assertSame('pending', Zippio_Setup_Wizard_Constants::STATUS_PENDING);
    $this->assertSame('in_progress', Zippio_Setup_Wizard_Constants::STATUS_IN_PROGRESS);
    $this->assertSame('completed', Zippio_Setup_Wizard_Constants::STATUS_COMPLETED);
    $this->assertSame('dismissed', Zippio_Setup_Wizard_Constants::STATUS_DISMISSED);
  }

  public function test_get_steps_progress_labels_omit_optional_mark(): void {
    foreach (Zippio_Setup_Wizard_Constants::get_steps() as $definition) {
      $this->assertArrayNotHasKey('optional', $definition);
      $this->assertStringNotContainsStringIgnoringCase('optional', $definition['label']);
    }
  }

  public function test_get_steps_has_eleven_indexed_entries_with_slug_and_label(): void {
    $steps = Zippio_Setup_Wizard_Constants::get_steps();

    $this->assertCount(Zippio_Setup_Wizard_Constants::STEP_COUNT, $steps);
    $this->assertSame(range(1, Zippio_Setup_Wizard_Constants::STEP_COUNT), array_keys($steps));

    foreach ($steps as $step_number => $definition) {
      $this->assertIsInt($step_number);
      $this->assertArrayHasKey('slug', $definition);
      $this->assertArrayHasKey('label', $definition);
      $this->assertIsString($definition['slug']);
      $this->assertNotSame('', $definition['slug']);
      $this->assertIsString($definition['label']);
      $this->assertNotSame('', $definition['label']);
    }
  }

  /**
   * @return array<string, array{0: int, 1: string}>
   */
  public static function validStepSlugProvider(): array {
    return [
      'step 1 welcome' => [1, Zippio_Setup_Wizard_Constants::STEP_SLUG_WELCOME],
      'step 2 first form' => [2, Zippio_Setup_Wizard_Constants::STEP_SLUG_FIRST_FORM],
      'step 3 places' => [3, Zippio_Setup_Wizard_Constants::STEP_SLUG_PLACES],
      'step 4 recaptcha' => [4, Zippio_Setup_Wizard_Constants::STEP_SLUG_RECAPTCHA],
      'step 5 email delivery' => [5, Zippio_Setup_Wizard_Constants::STEP_SLUG_EMAIL_DELIVERY],
      'step 6 form email' => [6, Zippio_Setup_Wizard_Constants::STEP_SLUG_FORM_EMAIL],
      'step 7 customer email' => [7, Zippio_Setup_Wizard_Constants::STEP_SLUG_CUSTOMER_EMAIL],
      'step 8 servicem8 connect' => [8, Zippio_Setup_Wizard_Constants::STEP_SLUG_SERVICEM8_CONNECT],
      'step 9 servicem8 mapping' => [9, Zippio_Setup_Wizard_Constants::STEP_SLUG_SERVICEM8_MAPPING],
      'step 10 form appearance' => [10, Zippio_Setup_Wizard_Constants::STEP_SLUG_FORM_APPEARANCE],
      'step 11 completion' => [11, Zippio_Setup_Wizard_Constants::STEP_SLUG_COMPLETION],
    ];
  }

  /**
   * @dataProvider validStepSlugProvider
   */
  public function test_slug_for_step_returns_slug_for_valid_steps(int $step, string $expected_slug): void {
    $this->assertSame($expected_slug, Zippio_Setup_Wizard_Constants::slug_for_step($step));
  }

  /**
   * @return array<string, array{0: int}>
   */
  public static function invalidStepSlugProvider(): array {
    return [
      'zero' => [0],
      'below min' => [-1],
      'above max' => [12],
    ];
  }

  /**
   * @dataProvider invalidStepSlugProvider
   */
  public function test_slug_for_step_returns_null_for_out_of_range_steps(int $step): void {
    $this->assertNull(Zippio_Setup_Wizard_Constants::slug_for_step($step));
  }

  /**
   * @return array<string, array{0: int, 1: bool}>
   */
  public static function isValidStepProvider(): array {
    return [
      'below min' => [0, false],
      'min boundary' => [Zippio_Setup_Wizard_Constants::STEP_MIN, true],
      'mid range' => [6, true],
      'max boundary' => [Zippio_Setup_Wizard_Constants::STEP_MAX, true],
      'above max' => [Zippio_Setup_Wizard_Constants::STEP_MAX + 1, false],
      'negative' => [-5, false],
    ];
  }

  /**
   * @dataProvider isValidStepProvider
   */
  public function test_is_valid_step(int $step, bool $expected): void {
    $this->assertSame($expected, Zippio_Setup_Wizard_Constants::is_valid_step($step));
  }
}
