<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class ZiaScreenshot
{
  public const MAX_BYTES = 5_242_880;

  /** @var list<string> */
  public const ALLOWED_MEDIA_TYPES = [
    'image/jpeg',
    'image/png',
    'image/webp',
  ];

  /**
   * @return array{media_type: string, data: string}
   */
  public static function validateUploadedFile(UploadedFile $file): array
  {
    if (! $file->isValid()) {
      throw ValidationException::withMessages([
        'screenshot' => ['Screenshot must be a JPEG, PNG, or WebP image up to 5 MB.'],
      ]);
    }

    if ($file->getSize() > self::MAX_BYTES) {
      throw ValidationException::withMessages([
        'screenshot' => ['Screenshot must be 5 MB or smaller.'],
      ]);
    }

    $binary = file_get_contents($file->getRealPath());
    if (! is_string($binary) || $binary === '') {
      throw ValidationException::withMessages([
        'screenshot' => ['Screenshot must be a JPEG, PNG, or WebP image up to 5 MB.'],
      ]);
    }

    $detected = self::detectMediaType($binary);
    if ($detected === null) {
      throw ValidationException::withMessages([
        'screenshot' => ['Screenshot must be a JPEG, PNG, or WebP image.'],
      ]);
    }

    return self::validateBinary($detected, $binary);
  }

  /**
   * Normalizes raw image bytes for downstream LLM image blocks (base64 in service layer only).
   *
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