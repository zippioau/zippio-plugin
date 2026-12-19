<?php

declare(strict_types=1);

/**
 * Dumps address-autocomplete country labels for schema codegen (CLI only).
 */
defined('ABSPATH') || define('ABSPATH', '/');

require dirname(__DIR__).'/wp/data/countries.php';

$countries = zippio_get_countries();
unset($countries['']);

$normalized = [];
foreach ($countries as $code => $name) {
  if (!is_string($code) || !is_string($name) || strlen($code) !== 2) {
    continue;
  }
  $normalized[strtolower($code)] = $name;
}

echo json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);