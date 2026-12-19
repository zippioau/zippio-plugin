<?php

defined('ABSPATH') || exit;

class Zippio_Form_Repository {
  /** @var string[] */
  private const RECORD_COLUMNS = ['name', 'fields', 'email', 'customer_email', 'servicem8', 'appearance'];

  /**
   * @return array{
   *   id: string,
   *   name: string,
   *   fields: string,
   *   customer_email: string,
   *   email: string,
   *   servicem8: string,
   *   appearance: string|null,
   *   created_at: string,
   *   updated_at: string
   * }|null
   */
  public function find_by_id(int $id): ?array {
    global $wpdb;

    $table = $this->get_table();
    $row = $wpdb->get_row(
      $wpdb->prepare("SELECT * FROM $table WHERE id = %d", $id),
      ARRAY_A
    );

    return is_array($row) ? $row : null;
  }

  /**
   * @return array<int, array{
   *   id: string,
   *   name: string,
   *   fields: string,
   *   customer_email: string,
   *   email: string,
   *   servicem8: string,
   *   appearance: string|null,
   *   created_at: string,
   *   updated_at: string
   * }>
   */
  public function find_all(): array {
    global $wpdb;

    $table = $this->get_table();
    $rows = $wpdb->get_results("SELECT * FROM $table ORDER BY created_at DESC", ARRAY_A);

    return is_array($rows) ? $rows : [];
  }

  /**
   * @param array{
   *   name?: string,
   *   fields?: string,
   *   email?: string,
   *   customer_email?: string,
   *   servicem8?: string,
   *   appearance?: string|null
   * } $record
   */
  public function insert(array $record): int|false {
    global $wpdb;

    $data = $this->prepare_record_data($record);
    if ($data === null) {
      return false;
    }

    $result = $wpdb->insert($this->get_table(), $data['values'], $data['formats']);
    if ($result === false) {
      return false;
    }

    return (int) $wpdb->insert_id;
  }

  /**
   * @param array{
   *   name?: string,
   *   fields?: string,
   *   email?: string,
   *   customer_email?: string,
   *   servicem8?: string,
   *   appearance?: string|null
   * } $record
   */
  public function update(int $id, array $record): bool {
    global $wpdb;

    $data = $this->prepare_record_data($record);
    if ($data === null) {
      return false;
    }

    $result = $wpdb->update(
      $this->get_table(),
      $data['values'],
      ['id' => $id],
      $data['formats'],
      ['%d']
    );

    return $result !== false;
  }

  public function delete(int $id): bool {
    global $wpdb;

    $result = $wpdb->delete($this->get_table(), ['id' => $id], ['%d']);

    return $result !== false;
  }

  private function get_table(): string {
    global $wpdb;

    return $wpdb->prefix.'zippio_forms';
  }

  /**
   * @param array<string, mixed> $record
   * @return array{values: array<string, string>, formats: string[]}|null
   */
  private function prepare_record_data(array $record): ?array {
    $values = [];
    $formats = [];

    foreach (self::RECORD_COLUMNS as $column) {
      if (!array_key_exists($column, $record)) {
        continue;
      }

      $values[$column] = (string) $record[$column];
      $formats[] = '%s';
    }

    if ($values === []) {
      return null;
    }

    return [
      'values' => $values,
      'formats' => $formats,
    ];
  }
}
