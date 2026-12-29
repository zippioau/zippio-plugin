<?php

namespace App\Services;

class ZiaChatHandoffParser
{
  private const MAX_REPLY_UNWRAP_DEPTH = 4;

  /** @var list<string> */
  public const ALLOWED_HANDOFFS = [
    'waitlist',
    'website_quote',
    'install',
    'websites_seo',
    'contact',
    'support',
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

    $result = $this->finalize($this->parseCandidate($this->normalizeRawCompletion($raw), $raw));

    for ($depth = 0; $depth < self::MAX_REPLY_UNWRAP_DEPTH; $depth++) {
      $reply = trim($result['reply']);
      if ($reply === '' || ! str_starts_with($reply, '{')) {
        break;
      }

      $inner = $this->finalize($this->parseCandidate($this->normalizeRawCompletion($reply), $reply));

      if ($inner['reply'] === $result['reply'] && $inner['handoff'] === $result['handoff']) {
        break;
      }

      $result = [
        'reply' => $inner['reply'],
        'handoff' => $result['handoff'] ?? $inner['handoff'],
      ];
    }

    return $this->finalize($result);
  }

  /**
   * @return array{reply: string, handoff: string|null}
   */
  private function parseCandidate(string $candidate, string $rawFallback): array
  {
    if ($candidate === '') {
      return [
        'reply' => '',
        'handoff' => null,
      ];
    }

    $decoded = json_decode($candidate, true);

    if (is_array($decoded)) {
      return $this->parseDecodedArray($decoded, $rawFallback);
    }

    if (str_starts_with($candidate, '{')) {
      $extractedReply = $this->extractReplyFromBrokenJson($candidate);

      if ($extractedReply !== null && trim($extractedReply) !== '') {
        return [
          'reply' => trim($extractedReply),
          'handoff' => $this->extractHandoffFromBrokenJson($candidate),
        ];
      }
    }

    return [
      'reply' => $candidate !== $rawFallback ? $candidate : $rawFallback,
      'handoff' => null,
    ];
  }

  private function normalizeRawCompletion(string $raw): string
  {
    $trimmed = trim($raw);

    if ($trimmed === '') {
      return $trimmed;
    }

    if (preg_match('/^```(?:json)?\s*\R([\s\S]*?)\R?```\s*$/i', $trimmed, $matches) === 1) {
      $trimmed = trim($matches[1]);
    }

    if (! str_starts_with($trimmed, '{') && str_contains($trimmed, '"reply"')) {
      $start = strpos($trimmed, '{');
      $end = strrpos($trimmed, '}');

      if ($start !== false && $end !== false && $end > $start) {
        $trimmed = substr($trimmed, $start, $end - $start + 1);
      }
    }

    return $trimmed;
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
      '/\n?\s*Handoff\s*:\s*(?:null|waitlist|website[_ ]quote|install|websites[_ ]seo|contact|support)\b\.?\s*$/iu',
      '',
      $text,
    );

    $text = (string) preg_replace('/\*\*([^*]+)\*\*/', '$1', $text);

    $text = (string) preg_replace(
      '/\bUse Book and pay for an install in the footer below\.?/iu',
      'Tap the Install button in this chat to book, or Contact us if you prefer.',
      $text,
    );
    $text = (string) preg_replace('/\bin the (?:chat )?footer below\b/iu', 'in this chat', $text);
    $text = (string) preg_replace('/\bbelow in the (?:chat )?footer\b/iu', 'in this chat', $text);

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

    if (preg_match('/\bEmail support\b/ui', $reply) === 1 || preg_match('/\bsupport team\b/ui', $reply) === 1) {
      return 'support';
    }

    if (preg_match('/\bContact us\b/ui', $reply) === 1) {
      return 'contact';
    }

    return null;
  }

  private function replySuggestsWebsiteQuoteHandoff(string $reply): bool
  {
    if (preg_match('/\b(?:tap|hit|press)\s+(?:the\s+)?yes\b/ui', $reply) === 1
      || preg_match('/\byes or no\b/ui', $reply) === 1) {
      return preg_match('/\bnew website\b/ui', $reply) === 1;
    }

    return preg_match('/Interested in a new website\?/ui', $reply) === 1;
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