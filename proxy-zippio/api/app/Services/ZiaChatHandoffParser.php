<?php

namespace App\Services;

class ZiaChatHandoffParser
{
  /** @var list<string> */
  public const ALLOWED_HANDOFFS = [
    'waitlist',
    'website_quote',
    'install',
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

    if (! is_array($decoded)) {
      return [
        'reply' => $raw,
        'handoff' => null,
      ];
    }

    $replyValue = $decoded['reply'] ?? null;

    if (! is_string($replyValue) || trim($replyValue) === '') {
      return [
        'reply' => $raw,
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
}