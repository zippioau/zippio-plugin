<?php

namespace App\Support;

/**
 * Builds multipart/form-data bodies (field order is stable for install-auth signing).
 */
class ZiaMultipartBody
{
  /**
   * @param  array<string, string>  $fields
   * @param  list<array{name: string, filename: string, mime: string, contents: string}>  $files
   * @return array{body: string, boundary: string}
   */
  public static function build(array $fields, array $files, ?string $boundary = null): array
  {
    $boundary = $boundary ?? 'zippio_'.bin2hex(random_bytes(12));

    $body = '';
    foreach ($fields as $name => $value) {
      $body .= '--'.$boundary."\r\n";
      $body .= 'Content-Disposition: form-data; name="'.$name."\"\r\n\r\n";
      $body .= $value."\r\n";
    }

    foreach ($files as $file) {
      $body .= '--'.$boundary."\r\n";
      $body .= 'Content-Disposition: form-data; name="'.$file['name'].'"; filename="'.$file['filename']."\"\r\n";
      $body .= 'Content-Type: '.$file['mime']."\r\n\r\n";
      $body .= $file['contents']."\r\n";
    }

    $body .= '--'.$boundary."--\r\n";

    return [
      'body' => $body,
      'boundary' => $boundary,
    ];
  }
}