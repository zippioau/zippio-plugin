<?php

namespace App\Services;

class ZiaChatHandoffParser
{
  /** @var list<string> */
  public const ALLOWED_HANDOFFS = [
    'waitlist',
    'website_quote',
    'install',
    'websites_seo',
  ];

  /**
   * @return array{reply: string, handoff: string|null}
   */
  public function parse(string $raw): array
  {
    $trimmed = trim($raw);

    if ($trimmed === '') {
      return [
        'reply' => '',
        'handoff' => null,
      ];
    }

    $decoded = json_decode($trimmed, true);

    if (is_array($decoded)) {
      return $this->parseDecodedArray($decoded, $raw);
    }

    if (str_starts_with($trimmed, '{')) {
      $extractedReply = $this->extractReplyFromBrokenJson($trimmed);

      if ($extractedReply !== null && trim($extractedReply) !== '') {
        return [
          'reply' => trim($extractedReply),
          'handoff' => $this->extractHandoffFromBrokenJson($trimmed),
        ];
      }
    }

    return [
      'reply' => $raw,
      'handoff' => null,
    ];
  }

  /**
   * @param  array<string, mixed>  $decoded
   * @return array{reply: string, handoff: string|null}
   */
  private function parseDecodedArray(array $decoded, string $rawFallback): array
  {
    $replyValue = $decoded['reply'] ?? null;

    if (! is_string($replyValue) || trim($replyValue) === '') {
      return [
        'reply' => $rawFallback,
        'handoff' => null,
      ];
    }

    $reply = trim($replyValue);
    $allowedKeys = ['reply', 'handoff'];
    $keys = array_keys($decoded);
    $hasExtraKeys = ! empty(array_diff($keys, $allowedKeys));

    if ($hasExtraKeys) {
      return [
        'reply' => $reply,
        'handoff' => null,
      ];
    }

    $handoff = null;

    if (array_key_exists('handoff', $decoded)) {
      $candidate = $decoded['handoff'];

      if ($candidate === null) {
        $handoff = null;
      } elseif (is_string($candidate) && in_array($candidate, self::ALLOWED_HANDOFFS, true)) {
        $handoff = $candidate;
      }
    }

    return [
      'reply' => $reply,
      'handoff' => $handoff,
    ];
  }

  private function extractReplyFromBrokenJson(string $text): ?string
  {
    $stringBody = '(?:\\\\.|[^"\\\\])*';

    if (preg_match('/"reply"\s*:\s*"('.$stringBody.')"/s', $text, $matches) === 1) {
      return $this->decodeJsonStringFragment($matches[1]);
    }

    if (preg_match('/"reply"\s*:\s*"('.$stringBody.')/s', $text, $matches) === 1 && $matches[1] !== '') {
      return $this->decodeJsonStringFragment($matches[1]);
    }

    return null;
  }

  private function decodeJsonStringFragment(string $fragment): string
  {
    $decoded = json_decode('"'.$fragment.'"', true);

    return is_string($decoded) ? $decoded : $fragment;
  }

  private function extractHandoffFromBrokenJson(string $text): ?string
  {
    if (preg_match('/"handoff"\s*:\s*null/', $text) === 1) {
      return null;
    }

    $allowed = implode('|', self::ALLOWED_HANDOFFS);

    if (preg_match('/"handoff"\s*:\s*"('.$allowed.')"/', $text, $matches) === 1) {
      return $matches[1];
    }

    return null;
  }
}