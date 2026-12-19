<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

class Zippio_ServiceM8_Cache_Repository {
  private string $staffs_table;

  private string $categories_table;

  public function __construct() {
    global $wpdb;

    $this->staffs_table = $wpdb->prefix.'zippio_servicem8_job_staffs';
    $this->categories_table = $wpdb->prefix.'zippio_servicem8_job_categories';
  }

  /**
   * @param array<int, array<string, mixed>> $staffs
   */
  public function sync_staffs(array $staffs): void {
    $synced_uuids = [];

    foreach ($staffs as $staff) {
      if (empty($staff['uuid']) || !rest_sanitize_boolean($staff['active'] ?? false)) {
        continue;
      }

      $this->upsert_row($this->staffs_table, (string) $staff['uuid'], [
        'first' => $staff['first'] ?? '',
        'last' => $staff['last'] ?? '',
      ], ['%s', '%s']);

      $synced_uuids[] = (string) $staff['uuid'];
    }

    $this->delete_rows_not_in_uuids($this->staffs_table, $synced_uuids);
  }

  /**
   * @param array<int, array<string, mixed>> $categories
   */
  public function sync_categories(array $categories): void {
    $synced_uuids = [];

    foreach ($categories as $category) {
      if (empty($category['uuid']) || empty($category['name'])) {
        continue;
      }

      $this->upsert_row($this->categories_table, (string) $category['uuid'], [
        'name' => $category['name'],
      ], ['%s']);

      $synced_uuids[] = (string) $category['uuid'];
    }

    $this->delete_rows_not_in_uuids($this->categories_table, $synced_uuids);
  }

  /**
   * @return array<int, array{uuid: string, first: string, last: string}>
   */
  public function get_staffs_for_select(): array {
    global $wpdb;

    $rows = $wpdb->get_results(
      "SELECT uuid, first, last FROM {$this->staffs_table} ORDER BY first, last ASC",
      ARRAY_A
    );

    return is_array($rows) ? $rows : [];
  }

  /**
   * @return array<int, array{uuid: string, name: string}>
   */
  public function get_categories_for_select(): array {
    global $wpdb;

    $rows = $wpdb->get_results(
      "SELECT uuid, name FROM {$this->categories_table} ORDER BY name ASC",
      ARRAY_A
    );

    return is_array($rows) ? $rows : [];
  }

  /**
   * @return array<int, array{first: string, last: string}>
   */
  public function get_staffs_display(): array {
    global $wpdb;

    $rows = $wpdb->get_results(
      "SELECT first, last FROM {$this->staffs_table} ORDER BY first, last ASC",
      ARRAY_A
    );

    return is_array($rows) ? $rows : [];
  }

  /**
   * @return array<int, array{name: string}>
   */
  public function get_categories_display(): array {
    global $wpdb;

    $rows = $wpdb->get_results(
      "SELECT name FROM {$this->categories_table} ORDER BY name ASC",
      ARRAY_A
    );

    return is_array($rows) ? $rows : [];
  }

  /**
   * @param array<string, mixed> $row_data
   * @param string[] $formats
   */
  private function upsert_row(string $table, string $uuid, array $row_data, array $formats): void {
    global $wpdb;

    $insert_data = array_merge(['uuid' => $uuid], $row_data);
    $columns = array_keys($insert_data);
    $value_formats = array_merge(['%s'], $formats);

    $update_assignments = [];
    foreach (array_keys($row_data) as $column) {
      $update_assignments[] = "`{$column}` = VALUES(`{$column}`)";
    }

    $columns_sql = '`'.implode('`, `', $columns).'`';
    $placeholders_sql = implode(', ', $value_formats);
    $update_sql = implode(', ', $update_assignments);

    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table/column names are internal.
    $sql = "INSERT INTO `{$table}` ({$columns_sql}) VALUES ({$placeholders_sql}) ON DUPLICATE KEY UPDATE {$update_sql}";

    $wpdb->query($wpdb->prepare($sql, ...array_values($insert_data)));
  }

  /**
   * @param string[] $uuids
   */
  private function delete_rows_not_in_uuids(string $table, array $uuids): void {
    global $wpdb;

    if ($uuids === []) {
      $wpdb->query("DELETE FROM $table");
      return;
    }

    $placeholders = implode(', ', array_fill(0, count($uuids), '%s'));
    $wpdb->query($wpdb->prepare(
      "DELETE FROM $table WHERE uuid NOT IN ($placeholders)",
      ...$uuids
    ));
  }
}
