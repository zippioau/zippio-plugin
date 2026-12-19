#!/bin/sh
# Verify compiled admin/public/zia-widget assets exist before packaging a production ZIP.

set -eu

ROOT_DIR=$(CDPATH= cd -- "$(dirname "$0")/.." && pwd)
PLUGIN_DIR="$ROOT_DIR/wordpress/wp-content/plugins/zippio/wp"

verify_context() {
  context=$1
  manifest_path="$PLUGIN_DIR/assets/$context/manifest.json"

  if [ ! -f "$manifest_path" ]; then
    printf 'Missing compiled assets for %s: %s\n' "$context" "$manifest_path" >&2
    printf 'Run make plugin-assets-build before make plugin-wp-zip.\n' >&2
    return 1
  fi

  php -r '
    $context = $argv[1];
    $manifest_path = $argv[2];
    $manifest = json_decode((string) file_get_contents($manifest_path), true);
    if (!is_array($manifest)) {
      fwrite(STDERR, "Invalid manifest for {$context}: {$manifest_path}\n");
      exit(1);
    }
  $entry = $manifest["src/main.ts"] ?? null;
  if (!is_array($entry)) {
    $entries = [];
    foreach ($manifest as $key => $item) {
      if (!is_string($key) || !is_array($item)) {
        continue;
      }
      if (!empty($item["isEntry"])) {
        $entries[] = $item;
      }
    }
    if (count($entries) === 1) {
      $entry = $entries[0];
    }
  }
    if (!is_array($entry) || empty($entry["file"]) || !is_string($entry["file"])) {
      fwrite(STDERR, "Manifest entry src/main.ts missing JS file for {$context}: {$manifest_path}\n");
      exit(1);
    }
    $js_path = dirname($manifest_path) . "/" . $entry["file"];
    if (!is_file($js_path)) {
      fwrite(STDERR, "Compiled JS file missing for {$context}: {$js_path}\n");
      exit(1);
    }
    if (isset($entry["css"]) && is_array($entry["css"])) {
      foreach ($entry["css"] as $css_file) {
        if (!is_string($css_file) || $css_file === "") {
          fwrite(STDERR, "Manifest entry src/main.ts has invalid CSS for {$context}: {$manifest_path}\n");
          exit(1);
        }
        $css_path = dirname($manifest_path) . "/" . $css_file;
        if (!is_file($css_path)) {
          fwrite(STDERR, "Compiled CSS file missing for {$context}: {$css_path}\n");
          exit(1);
        }
      }
    }
    if ($context === "zia-widget") {
      $photo_path = null;
      foreach ($manifest as $item) {
        if (!is_array($item) || empty($item["file"]) || !is_string($item["file"])) {
          continue;
        }
        if (str_ends_with($item["file"], ".webp")) {
          $candidate = dirname($manifest_path) . "/" . $item["file"];
          if (is_file($candidate)) {
            $photo_path = $candidate;
            break;
          }
        }
      }
      if ($photo_path === null) {
        fwrite(STDERR, "Compiled photo asset missing for zia-widget: {$manifest_path}\n");
        exit(1);
      }
    }
  ' "$context" "$manifest_path"
}

errors=0

for context in admin public zia-widget; do
  if ! verify_context "$context"; then
    errors=$((errors + 1))
  fi
done

if [ "$errors" -gt 0 ]; then
  exit 1
fi

printf 'Compiled admin, public, and zia-widget assets are present.\n'