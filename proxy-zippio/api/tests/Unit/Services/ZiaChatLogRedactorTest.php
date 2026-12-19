<?php

use App\Services\ZiaChatLogRedactor;

describe('Zia chat log redaction', function () {
  it('strips password-like assignments from strings', function () {
    $redactor = new ZiaChatLogRedactor;

    $result = $redactor->redactString('My password=SuperSecret123 is wrong');

    expect($result)->toBe('My password=[REDACTED] is wrong');
  });

  it('strips licence-like assignments from strings', function () {
    $redactor = new ZiaChatLogRedactor;

    $result = $redactor->redactString('Here is my licence key: sk-ant-api03-abcdefghijklmnop');

    expect($result)->toContain('[REDACTED]')
      ->and($result)->not->toContain('sk-ant-api03');
  });

  it('redacts nested transcript structures', function () {
    $redactor = new ZiaChatLogRedactor;

    $redacted = $redactor->redact([
      'user_message' => 'password=abc123',
      'context' => [
        'license_key' => 'should-hide',
        'wizard_step' => 5,
      ],
    ]);

    expect($redacted['user_message'])->toBe('password=[REDACTED]')
      ->and($redacted['context']['license_key'])->toBe('[REDACTED]')
      ->and($redacted['context']['wizard_step'])->toBe(5);
  });
});