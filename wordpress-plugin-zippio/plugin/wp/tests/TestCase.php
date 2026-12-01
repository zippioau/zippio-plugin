<?php

declare(strict_types=1);

namespace Zippio\Tests;

use PHPUnit\Framework\TestCase as PHPUnitTestCase;

/**
 * Base test case for Zippio plugin unit tests (standalone, no WP test suite).
 */
abstract class TestCase extends PHPUnitTestCase {
  protected function setUp(): void {
    parent::setUp();
    \Zippio_License::invalidate_cache();
  }

  protected function tearDown(): void {
    \Zippio_License::invalidate_cache();
    parent::tearDown();
  }
}
