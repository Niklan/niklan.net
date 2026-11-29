<?php

declare(strict_types=1);

namespace Drupal\Tests\app_platform\Unit\Llms;

use Drupal\app_platform\Llms\LlmsRoutePolicy;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Routing\Route;

#[CoversClass(LlmsRoutePolicy::class)]
final class LlmsRoutePolicyTest extends UnitTestCase {

  #[DataProvider('routeOptionProvider')]
  public function testRouteOptionControlsSupport(array $options, bool $expected): void {
    $route = new Route('/custom', options: $options);
    $route_match = $this->createRouteMatch('app_custom.page', $route);

    self::assertSame($expected, new LlmsRoutePolicy()->isSupported($route_match));
  }

  #[DataProvider('contentRouteProvider')]
  public function testRouteNameDeterminesSupport(string $route_name, bool $expected): void {
    $route_match = $this->createRouteMatch($route_name, new Route('/foo'));

    self::assertSame($expected, new LlmsRoutePolicy()->isSupported($route_match));
  }

  #[DataProvider('routeOptionProvider')]
  public function testIsSupportedRouteWithOption(array $options, bool $expected): void {
    $route = new Route('/custom', options: $options);

    self::assertSame($expected, new LlmsRoutePolicy()->isSupportedRoute($route, 'app_custom.page'));
  }

  public function testIsSupportedRouteByName(): void {
    $policy = new LlmsRoutePolicy();

    self::assertTrue($policy->isSupportedRoute(new Route('/node/{node}'), 'entity.node.canonical'));
    self::assertFalse($policy->isSupportedRoute(new Route('/comment/reply/{node}'), 'comment.reply'));
    self::assertFalse($policy->isSupportedRoute(new Route('/foo'), route_name: NULL));
  }

  public function testMissingRouteObject(): void {
    $route_match = $this->createMock(RouteMatchInterface::class);
    $route_match->method('getRouteObject')->willReturn(NULL);

    self::assertFalse(new LlmsRoutePolicy()->isSupported($route_match));
  }

  /**
   * @return array<string, array{array<string, bool>, bool}>
   */
  public static function routeOptionProvider(): array {
    return [
      'opted in' => [['_llms' => TRUE], TRUE],
      'opted out' => [['_llms' => FALSE], FALSE],
      'no option, not allowlisted' => [[], FALSE],
    ];
  }

  /**
   * @return array<string, array{string, bool}>
   */
  public static function contentRouteProvider(): array {
    return [
      'node canonical' => ['entity.node.canonical', TRUE],
      'taxonomy term canonical' => ['entity.taxonomy_term.canonical', TRUE],
      'comment reply' => ['comment.reply', FALSE],
      'user login' => ['user.login', FALSE],
      'error page' => ['system.404', FALSE],
    ];
  }

  private function createRouteMatch(string $route_name, Route $route): RouteMatchInterface {
    $route_match = $this->createMock(RouteMatchInterface::class);
    $route_match->method('getRouteName')->willReturn($route_name);
    $route_match->method('getRouteObject')->willReturn($route);

    return $route_match;
  }

}
