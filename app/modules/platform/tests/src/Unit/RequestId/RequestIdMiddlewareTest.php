<?php

declare(strict_types=1);

namespace Drupal\Tests\app_platform\Unit\RequestId;

use Drupal\app_platform\RequestId\RequestIdMiddleware;
use Drupal\app_platform\RequestId\RequestIdResolver;
use Drupal\Component\Uuid\UuidInterface;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\HttpKernelInterface;

#[CoversClass(RequestIdMiddleware::class)]
final class RequestIdMiddlewareTest extends UnitTestCase {

  use ProphecyTrait;

  public function testStampsRequestAndResponse(): void {
    $request = Request::create('/');
    $request->headers->set('X-Request-Id', 'from-proxy');

    $response = $this->middleware(new Response())->handle($request);

    self::assertSame('from-proxy', $request->headers->get('X-Request-Id'));
    self::assertSame('from-proxy', $response->headers->get('X-Request-Id'));
    self::assertSame('request-id;desc="from-proxy"', $response->headers->get('Server-Timing'));
  }

  public function testReplacesIdStoredWithCachedResponse(): void {
    $cached = new Response();
    $cached->headers->set('X-Request-Id', 'request-that-filled-the-cache');

    $response = $this->middleware($cached)->handle(Request::create('/'));

    self::assertSame('generated-uuid', $response->headers->get('X-Request-Id'));
  }

  public function testKeepsOtherServerTimingEntries(): void {
    $inner = new Response();
    $inner->headers->set('Server-Timing', 'db;dur=12');

    $response = $this->middleware($inner)->handle(Request::create('/'));

    self::assertSame(['db;dur=12', 'request-id;desc="generated-uuid"'], $response->headers->all('server-timing'));
  }

  public function testSkipsSubRequests(): void {
    $request = Request::create('/');

    $response = $this->middleware(new Response())->handle($request, HttpKernelInterface::SUB_REQUEST);

    self::assertFalse($request->headers->has('X-Request-Id'));
    self::assertFalse($response->headers->has('X-Request-Id'));
  }

  private function middleware(Response $response): RequestIdMiddleware {
    $kernel = $this->prophesize(HttpKernelInterface::class);
    $kernel->handle(Argument::cetera())->willReturn($response);

    $uuid = $this->prophesize(UuidInterface::class);
    $uuid->generate()->willReturn('generated-uuid');

    return new RequestIdMiddleware($kernel->reveal(), new RequestIdResolver(new RequestStack(), $uuid->reveal()));
  }

}
