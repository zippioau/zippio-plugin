<?php

/**
 * Activation smoke for one compatibility cell. Loaded by WP-CLI eval-file.
 */

$failures = Zippio_Setup_Wizard::platform_failures();
if ($failures !== []) {
	fwrite(STDERR, 'platform failures: '.wp_json_encode($failures).PHP_EOL);
	exit(1);
}

global $wpdb;

$tables = [
	$wpdb->prefix.'zippio_forms',
	$wpdb->prefix.'zippio_submission_jobs',
	$wpdb->prefix.'zippio_slot_holds',
];

foreach ($tables as $table) {
	$found = $wpdb->get_var(
		$wpdb->prepare(
			'SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s',
			$table,
		),
	);
	if ($found !== $table) {
		fwrite(STDERR, "missing table {$table}\n");
		exit(1);
	}
}

foreach (['zippio_cleanup_orphan_uploads', 'zippio_retry_submission_jobs'] as $hook) {
	if (!wp_next_scheduled($hook)) {
		fwrite(STDERR, "missing cron {$hook}\n");
		exit(1);
	}
}

$db_version = get_option(Zippio_DB_Schema::DB_VERSION_OPTION);
if ((string) $db_version !== (string) Zippio_DB_Schema::CURRENT_VERSION) {
	fwrite(STDERR, "zippio_db_version is {$db_version}\n");
	exit(1);
}

echo "compat smoke ok\n";
