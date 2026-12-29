<?php

use App\Services\ZiaChatHandoffParser;

describe('ZiaChatHandoffParser', function () {
  it('accepts allowed handoff values', function () {
    $parser = new ZiaChatHandoffParser;

    $result = $parser->parse(json_encode([
      'reply' => 'Go ahead.',
      'handoff' => 'install',
    ], JSON_THROW_ON_ERROR));

    expect($result)->toBe([
      'reply' => 'Go ahead.',
      'handoff' => 'install',
    ]);
  });

  it('treats plain text as reply with null handoff', function () {
    $parser = new ZiaChatHandoffParser;

    $result = $parser->parse('Hello from Zia.');

    expect($result)->toBe([
      'reply' => 'Hello from Zia.',
      'handoff' => null,
    ]);
  });

  it('extracts reply from truncated model JSON', function () {
    $parser = new ZiaChatHandoffParser;
    $reply = 'Thanks for that — PHP 8.3 is all good.';

    $result = $parser->parse('{"reply":"'.$reply.'","handoff');

    expect($result)->toBe([
      'reply' => $reply,
      'handoff' => null,
    ]);
  });

  it('extracts handoff from truncated JSON when the handoff value is complete', function () {
    $parser = new ZiaChatHandoffParser;

    $result = $parser->parse('{"reply":"Book install?","handoff":"install","extra');

    expect($result)->toBe([
      'reply' => 'Book install?',
      'handoff' => 'install',
    ]);
  });

  it('decodes unicode escapes inside a recovered reply string', function () {
    $parser = new ZiaChatHandoffParser;

    $result = $parser->parse('{"reply":"Line one\u2014line two","handoff');

    expect($result)->toBe([
      'reply' => "Line one—line two",
      'handoff' => null,
    ]);
  });

  it('strips handoff leaks and markdown from plain-text replies', function () {
    $parser = new ZiaChatHandoffParser;

    $result = $parser->parse("Please delete that key.\n\nHandoff: null.");

    expect($result['reply'])->toBe('Please delete that key.')
      ->and($result['handoff'])->toBeNull();
  });

  it('strips markdown emphasis and infers install handoff when the Install button is mentioned', function () {
    $parser = new ZiaChatHandoffParser;

    $result = $parser->parse(json_encode([
      'reply' => 'Just hit the **Install** button and we will sort it.',
      'handoff' => null,
    ], JSON_THROW_ON_ERROR));

    expect($result)->toBe([
      'reply' => 'Just hit the Install button and we will sort it.',
      'handoff' => 'install',
    ]);
  });

  it('infers website_quote when a new-website yes or no prompt is present', function () {
    $parser = new ZiaChatHandoffParser;

    $result = $parser->parse(json_encode([
      'reply' => 'Interested in a new website? From $1,500. Just hit Yes or No below.',
      'handoff' => null,
    ], JSON_THROW_ON_ERROR));

    expect($result['handoff'])->toBe('website_quote');
  });

  it('infers website_quote for the standard interested prompt without yes or no wording', function () {
    $parser = new ZiaChatHandoffParser;

    $result = $parser->parse(json_encode([
      'reply' => 'Interested in a new website? From $1,500.',
      'handoff' => null,
    ], JSON_THROW_ON_ERROR));

    expect($result['handoff'])->toBe('website_quote');
  });

  it('infers contact when Contact us is mentioned in the reply', function () {
    $parser = new ZiaChatHandoffParser;

    $result = $parser->parse(json_encode([
      'reply' => 'Happy to book that — tap Contact us in this chat and mention installation and configuration.',
      'handoff' => null,
    ], JSON_THROW_ON_ERROR));

    expect($result['handoff'])->toBe('contact');
  });

  it('infers support when the reply mentions the support team', function () {
    $parser = new ZiaChatHandoffParser;

    $result = $parser->parse(json_encode([
      'reply' => 'If you would like to speak with a real person about Zippio, our support team can help.',
      'handoff' => null,
    ], JSON_THROW_ON_ERROR));

    expect($result['handoff'])->toBe('support');
  });

  it('rewrites legacy footer copy in replies', function () {
    $parser = new ZiaChatHandoffParser;

    $result = $parser->parse('Use Book and pay for an install in the footer below.');

    expect($result['reply'])->toBe(
      'Tap the Install button in this chat to book, or Contact us if you prefer.',
    );
  });

  it('parses markdown-fenced JSON completions', function () {
    $parser = new ZiaChatHandoffParser;

    $result = $parser->parse("```json\n".json_encode([
      'reply' => 'Yes — professional plugin install is available.',
      'handoff' => 'install',
    ], JSON_THROW_ON_ERROR)."\n```");

    expect($result)->toBe([
      'reply' => 'Yes — professional plugin install is available.',
      'handoff' => 'install',
    ]);
  });

  it('unwraps nested JSON when the reply field contains another envelope', function () {
    $parser = new ZiaChatHandoffParser;

    $result = $parser->parse(json_encode([
      'reply' => json_encode([
        'reply' => 'Website setup and plugin install are separate services — use Install for help.',
        'handoff' => 'install',
      ], JSON_THROW_ON_ERROR),
      'handoff' => 'install',
    ], JSON_THROW_ON_ERROR));

    expect($result['reply'])->toBe('Website setup and plugin install are separate services — use Install for help.')
      ->and($result['handoff'])->toBe('install');
  });
});