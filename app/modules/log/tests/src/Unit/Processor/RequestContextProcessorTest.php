<?php

declare(strict_types=1);

namespace Drupal\Tests\app_log\Unit\Processor;

use Drupal\app_log\Processor\RequestContextProcessor;
use Drupal\Tests\UnitTestCase;
use Monolog\Level;
use Monolog\LogRecord;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\HttpFoundation\InputBag;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

#[CoversClass(RequestContextProcessor::class)]
final class RequestContextProcessorTest extends UnitTestCase {

  public function testAddsHttpContext(): void {
    $request = Request::create('/node/5/edit', 'POST');
    $request->attributes->set('_route', 'entity.node.edit_form');
    $request->attributes->set('_raw_variables', new InputBag(['node' => '5']));

    self::assertSame([
      'sapi' => 'fpm-fcgi',
      'http_method' => 'POST',
      'route' => 'entity.node.edit_form',
      'route_params' => ['node' => '5'],
    ], $this->process($request, 'fpm-fcgi'));
  }

  public function testRouteParamsDefaultToEmpty(): void {
    self::assertSame([], $this->process(Request::create('/'), 'fpm-fcgi')['route_params']);
  }

  public function testCliRecordHasNoHttpFields(): void {
    $request = Request::create('/');
    $request->attributes->set('_route', 'entity.node.edit_form');

    self::assertSame(['sapi' => 'cli'], $this->process($request, 'cli'));
  }

  public function testWithoutRequest(): void {
    self::assertSame(['sapi' => 'fpm-fcgi'], $this->process(request: NULL, sapi: 'fpm-fcgi'));
  }

  /**
   * @return array<mixed>
   */
  private function process(?Request $request, string $sapi): array {
    $stack = new RequestStack();
    if ($request instanceof Request) {
      $stack->push($request);
    }
    $processor = new RequestContextProcessor($stack, $sapi);

    return $processor(new LogRecord(new \DateTimeImmutable(), 'test', Level::Info, 'message'))->extra;
  }

}
