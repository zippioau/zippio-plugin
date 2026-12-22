<?php

declare(strict_types=1);

namespace Zippio\Tests;

/**
 * @covers ::zippio_resolve_zippio_proxy_internal_base_url
 * @covers ::zippio_resolve_zippio_proxy_browser_base_url
 */
final class ProxyUrlResolutionTest extends TestCase {
  /**
   * @dataProvider internalResolutionProvider
   */
  public function test_resolve_internal_base_url_rewrites_local_traefik_hosts(
    string $configured,
    string $expected,
  ): void {
    $this->assertSame($expected, zippio_resolve_zippio_proxy_internal_base_url($configured));
  }

  /**
   * @return array<string, array{string, string}>
   */
  public static function internalResolutionProvider(): array {
    return [
      'localhost with path' => [
        'http://localhost:8200/api/external/servicem8',
        'http://zippio-proxy-api/api/external/servicem8',
      ],
      'api.localhost with path' => [
        'http://api.localhost:8200/api/external/proxy/google',
        'http://zippio-proxy-api/api/external/proxy/google',
      ],
      'production host unchanged' => [
        'https://p.example.com/api/external/servicem8',
        'https://p.example.com/api/external/servicem8',
      ],
      'docker internal hostname unchanged' => [
        'http://zippio-proxy-api/api/external/servicem8',
        'http://zippio-proxy-api/api/external/servicem8',
      ],
      'empty' => ['', ''],
    ];
  }

  /**
   * @dataProvider browserResolutionProvider
   */
  public function test_resolve_browser_base_url_rewrites_docker_service_host(
    string $configured,
    string $expected,
  ): void {
    $this->assertSame($expected, zippio_resolve_zippio_proxy_browser_base_url($configured));
  }

  /**
   * @return array<string, array{string, string}>
   */
  public static function browserResolutionProvider(): array {
    return [
      'docker service to localhost traefik' => [
        'http://zippio-proxy-api/api/external/servicem8',
        'http://localhost:8200/api/external/servicem8',
      ],
      'localhost unchanged' => [
        'http://localhost:8200/api/external/servicem8',
        'http://localhost:8200/api/external/servicem8',
      ],
      'empty' => ['', ''],
    ];
  }
}