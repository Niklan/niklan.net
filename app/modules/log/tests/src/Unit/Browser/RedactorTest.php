<?php

declare(strict_types=1);

namespace Drupal\Tests\app_log\Unit\Browser;

use Drupal\app_log\Browser\Redactor;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(Redactor::class)]
final class RedactorTest extends UnitTestCase {

  #[DataProvider('textProvider')]
  public function testRedact(string $text, string $expected): void {
    self::assertSame($expected, new Redactor()->redact($text));
  }

  /**
   * @return iterable<string, array{string, string}>
   */
  public static function textProvider(): iterable {
    yield 'token in query' => ['/reset?token=abc123&lang=en', '/reset?token=[redacted]&lang=en'];
    yield 'access key in URL' => ['https://x.test/a?api_key=k1', 'https://x.test/a?api_key=[redacted]'];
    yield 'password in text' => ['Failed: password=secret1 rejected', 'Failed: password=[redacted] rejected'];
    yield 'session id' => ['/cart?sessionid=42ab', '/cart?sessionid=[redacted]'];
    yield 'email' => ['No user jane.doe+1@example.co.uk', 'No user [email]'];
    yield 'nothing to hide' => ['Uncaught TypeError: x is undefined', 'Uncaught TypeError: x is undefined'];
    yield 'plain query' => ['/catalog?page=2&sort=price', '/catalog?page=2&sort=price'];
  }

}
