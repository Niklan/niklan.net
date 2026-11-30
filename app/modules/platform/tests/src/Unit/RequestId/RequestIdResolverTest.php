<?php

declare(strict_types=1);

namespace Drupal\Tests\app_platform\Unit\RequestId;

use Drupal\app_platform\RequestId\RequestIdResolver;
use Drupal\Component\Uuid\UuidInterface;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Prophecy\PhpUnit\ProphecyTrait;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

#[CoversClass(RequestIdResolver::class)]
final class RequestIdResolverTest extends UnitTestCase {

  use ProphecyTrait;

  public function testTakesIdFromHeader(): void {
    self::assertSame('abc.DEF_1-2', $this->resolver('abc.DEF_1-2', generations: 0)->get());
  }

  #[DataProvider('untrustedHeaderProvider')]
  public function testGeneratesIdOncePerProcess(?string $header): void {
    $resolver = $this->resolver($header, generations: 1);

    self::assertSame('generated-uuid', $resolver->get());
    self::assertSame('generated-uuid', $resolver->get());
  }

  public function testGeneratesIdWithoutRequest(): void {
    $uuid = $this->prophesize(UuidInterface::class);
    $uuid->generate()->shouldBeCalledOnce()->willReturn('generated-uuid');

    self::assertSame('generated-uuid', new RequestIdResolver(new RequestStack(), $uuid->reveal())->get());
  }

  public function testFromRequestReadsGivenRequest(): void {
    $request = Request::create('/');
    $request->headers->set(RequestIdResolver::HEADER, 'from-proxy');

    $resolver = new RequestIdResolver(new RequestStack(), $this->prophesize(UuidInterface::class)->reveal());

    self::assertSame('from-proxy', $resolver->fromRequest($request));
  }

  /**
   * @return iterable<string, array{?string}>
   */
  public static function untrustedHeaderProvider(): iterable {
    yield 'missing' => [NULL];
    yield 'empty' => [''];
    yield 'too long' => [\str_repeat('a', 65)];
    yield 'unsafe characters' => ["abc\nInjected: 1"];
  }

  private function resolver(?string $header, int $generations): RequestIdResolver {
    $request = Request::create('/');
    if ($header !== NULL) {
      $request->headers->set(RequestIdResolver::HEADER, $header);
    }
    $stack = new RequestStack();
    $stack->push($request);

    $uuid = $this->prophesize(UuidInterface::class);
    $uuid->generate()->shouldBeCalledTimes($generations)->willReturn('generated-uuid');

    return new RequestIdResolver($stack, $uuid->reveal());
  }

}
