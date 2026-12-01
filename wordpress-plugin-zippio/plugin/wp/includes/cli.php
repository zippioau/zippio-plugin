<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

if (!defined('WP_CLI') || !WP_CLI) {
  return;
}

WP_CLI::add_command('zippio seed', 'Zippio_Seeder');
