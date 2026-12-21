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
});