<?php

describe('reverse proxy trust configuration', function () {
  it('registers trusted proxies only when APP_ENV is local', function () {
    $bootstrap = file_get_contents(base_path('bootstrap/app.php'));

    expect($bootstrap)->toContain('trustProxies')
      ->and($bootstrap)->toContain("env('APP_ENV') === 'local'");
  });
});