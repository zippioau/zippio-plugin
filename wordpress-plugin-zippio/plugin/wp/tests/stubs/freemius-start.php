<?php

declare(strict_types=1);

/**
 * Legacy PHPUnit stand-in for Freemius SDK start.php.
 *
 * Tests no longer swap this file into plugin/wp/freemius/. Instead, ZIPPIO_FS_SKIP_SDK
 * is defined in tests/support/freemius-bootstrap.php so zippio.php skips the SDK while
 * fs_dynamic_init() is stubbed in-process.
 */
