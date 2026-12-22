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
});