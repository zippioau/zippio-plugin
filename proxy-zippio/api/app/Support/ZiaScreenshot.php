<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

class ZiaScreenshot
{
  public const MAX_BYTES = 5_242_880;

  /** Base64 length for a full 5 MB payload (ceil(MAX_BYTES / 3) * 4). */
  public const MAX_BASE64_LENGTH = 6_990_508;

  /** @var list<string> */
  public const ALLOWED_MEDIA_TYPES = [
    'image/jpeg',
    'image/png',
    'image/webp',
  ];

  /**
   * @param  array{media_type?: mixed, data?: mixed}  $payload
   * @return array{media_type: string, data: string}
   */
  public static function validateJsonPayload(array $payload): array
  {
    $mediaType = $payload['media_type'] ?? null;
    $data = $payload['data'] ?? null;

    if (! is_string($mediaType) || ! is_string($data) || $data === '') {
      throw ValidationException::withMessages([
        'screenshot' => ['Screenshot must include a media type and base64 data.'],
      ]);
    }

    self::assertBase64PayloadWithinSize($data);

    return self::validateBinary($mediaType, self::decodeBase64($data));
  }

  /**
   * @return array{media_type: string, data: string}
   */
  public static function validateBinary(string $declaredMediaType, string $binary): array
  {
    if (! in_array($declaredMediaType, self::ALLOWED_MEDIA_TYPES, true)) {
      throw ValidationException::withMessages([
        'screenshot' => ['Screenshot must be a JPEG, PNG, or WebP image.'],
      ]);
    }

    if (strlen($binary) > self::MAX_BYTES) {
      throw ValidationException::withMessages([
        'screenshot' => ['Screenshot must be 5 MB or smaller.'],
      ]);
    }

    $detected = self::detectMediaType($binary);
    if ($detected === null || $detected !== $declaredMediaType) {
      throw ValidationException::withMessages([
        'screenshot' => ['Screenshot file type does not match its contents.'],
      ]);
    }

    return [
      'media_type' => $declaredMediaType,
      'data' => base64_encode($binary),
    ];
  }

  public static function assertBase64PayloadWithinSize(string $data): void
  {
    if (strlen($data) > self::MAX_BASE64_LENGTH) {
      throw ValidationException::withMessages([
        'screenshot' => ['Screenshot must be 5 MB or smaller.'],
      ]);
    }
  }

  public static function decodeBase64(string $data): string
  {
    $normalized = preg_replace('/\s+/', '', $data);
    if (! is_string($normalized) || $normalized === '') {
      throw ValidationException::withMessages([
        'screenshot' => ['Screenshot data must be valid base64.'],
      ]);
    }

    $binary = base64_decode($normalized, true);
    if ($binary === false) {
      throw ValidationException::withMessages([
        'screenshot' => ['Screenshot data must be valid base64.'],
      ]);
    }

    return $binary;
  }

  public static function detectMediaType(string $binary): ?string
  {
    if (str_starts_with($binary, "\x89PNG\r\n\x1a\n")) {
      return 'image/png';
    }

    if (str_starts_with($binary, "\xFF\xD8\xFF")) {
      return 'image/jpeg';
    }

    if (strlen($binary) >= 12 && substr($binary, 0, 4) === 'RIFF' && substr($binary, 8, 4) === 'WEBP') {
      return 'image/webp';
    }

    return null;
  }
}