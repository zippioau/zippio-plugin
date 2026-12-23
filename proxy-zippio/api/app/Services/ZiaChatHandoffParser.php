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
      return $this->finalize($this->parseDecodedArray($decoded, $raw));
    }

    if (str_starts_with($trimmed, '{')) {
      $extractedReply = $this->extractReplyFromBrokenJson($trimmed);

      if ($extractedReply !== null && trim($extractedReply) !== '') {
        return $this->finalize([
          'reply' => trim($extractedReply),
          'handoff' => $this->extractHandoffFromBrokenJson($trimmed),
        ]);
      }
    }

    return $this->finalize([
      'reply' => $raw,
      'handoff' => null,
    ]);
  }

  /**
   * @param  array{reply: string, handoff: string|null}  $parsed
   * @return array{reply: string, handoff: string|null}
   */
  private function finalize(array $parsed): array
  {
    $reply = $this->sanitizeReplyText($parsed['reply']);
    $handoff = $parsed['handoff'];

    if ($handoff === null && $reply !== '') {
      $handoff = $this->inferHandoffFromReply($reply);
    }

    return [
      'reply' => $reply,
      'handoff' => $handoff,
    ];
  }

  public function sanitizeReplyText(string $reply): string
  {
    $text = trim($reply);

    if ($text === '') {
      return '';
    }

    $allowedHandoffs = implode('|', self::ALLOWED_HANDOFFS);

    $text = (string) preg_replace(
      '/\n?\s*"?handoff"?\s*:\s*(?:null|"?(?:'.$allowedHandoffs.')"?)\.?\s*$/iu',
      '',
      $text,
    );

    $text = (string) preg_replace(
      '/\n?\s*Handoff\s*:\s*(?:null|waitlist|website[_ ]quote|install|websites[_ ]seo)\b\.?\s*$/iu',
      '',
      $text,
    );

    $text = (string) preg_replace('/\*\*([^*]+)\*\*/', '$1', $text);

    return rtrim($text);
  }

  private function inferHandoffFromReply(string $reply): ?string
  {
    if ($this->replySuggestsWebsiteQuoteHandoff($reply)) {
      return 'website_quote';
    }

    if (preg_match('/\bInstall button\b/u', $reply) === 1) {
      return 'install';
    }

    if (preg_match('/\bWebsites?\s*(?:&|and)\s*SEO\b/ui', $reply) === 1) {
      return 'websites_seo';
    }

    if (preg_match('/\bRegister interest\b/ui', $reply) === 1) {
      return 'waitlist';
    }

    return null;
  }

  private function replySuggestsWebsiteQuoteHandoff(string $reply): bool
  {
    if (! preg_match('/\bnew website\b/ui', $reply)) {
      return false;
    }

    return preg_match('/\b(?:tap|hit|press)\s+(?:the\s+)?yes\b/ui', $reply) === 1
      || preg_match('/\byes or no\b/ui', $reply) === 1;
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