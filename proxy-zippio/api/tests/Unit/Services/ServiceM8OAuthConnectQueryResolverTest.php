<?php

use App\Services\ServiceM8OAuthConnectQueryResolver;

describe('ServiceM8OAuthConnectQueryResolver', function () {
  beforeEach(function () {
    $this->resolver = new ServiceM8OAuthConnectQueryResolver();
  });

  it('parses a properly encoded connect query string', function () {
    $returnUrl = 'https://crm.example.com/wp-admin/admin.php?page=settings&tab=crm&servicem8_oauth=connected';
    $siteUrl = 'https://crm.example.com';
    $queryString = http_build_query([
      'return_url' => $returnUrl,
      'site_url' => $siteUrl,
      'ts' => '1700000000',
      'sig' => 'abc123',
    ], '', '&', PHP_QUERY_RFC3986);

    $resolved = $this->resolver->resolve($queryString);

    expect($resolved)->toBe([
      'return_url' => $returnUrl,
      'site_url' => $siteUrl,
      'ts' => 1_700_000_000,
      'sig' => 'abc123',
    ]);
  });

  it('parses return_url with nested query args when ampersands are not encoded', function () {
    $returnUrl = 'https://crm.example.com/wp-admin/admin.php?page=settings&tab=crm&servicem8_oauth=connected';
    $siteUrl = 'https://crm.example.com';
    $timestamp = 1_700_000_001;
    $signature = 'deadbeef';

    $queryString = 'return_url='.$returnUrl
      .'&site_url='.$siteUrl
      .'&ts='.$timestamp
      .'&sig='.$signature;

    $resolved = $this->resolver->resolve($queryString);

    expect($resolved)->toBe([
      'return_url' => $returnUrl,
      'site_url' => $siteUrl,
      'ts' => $timestamp,
      'sig' => $signature,
    ]);
  });

  it('returns an empty array when site_url marker is missing', function () {
    expect($this->resolver->resolve('return_url=https://crm.example.com/done'))->toBe([]);
  });
});
