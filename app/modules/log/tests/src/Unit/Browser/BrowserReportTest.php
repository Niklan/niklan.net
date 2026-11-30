<?php

declare(strict_types=1);

namespace Drupal\Tests\app_log\Unit\Browser;

use Drupal\app_log\Browser\BrowserReport;
use Drupal\app_log\Browser\BrowserReportType;
use Drupal\app_log\Exception\InvalidBrowserReportException;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(BrowserReport::class)]
final class BrowserReportTest extends UnitTestCase {

  public function testFromPayload(): void {
    $error = BrowserReport::fromPayload([
      'type' => 'error',
      'message' => 'Uncaught TypeError: x is undefined',
      'source' => 'https://example.com/app.js',
      'line' => 10,
      'column' => 5,
      'stack' => 'TypeError: x is undefined',
      'page' => 'https://example.com/node/1',
      'pageVersion' => '26.10.1',
      'unknown' => 'dropped',
    ], 'test-agent');

    self::assertEquals(new BrowserReport(
      BrowserReportType::Error,
      'Uncaught TypeError: x is undefined',
      'https://example.com/app.js',
      10,
      5,
      'TypeError: x is undefined',
      'https://example.com/node/1',
      'test-agent',
      '26.10.1',
    ), $error);
  }

  public function testDefaults(): void {
    $error = BrowserReport::fromPayload(['type' => 'unhandledrejection'], '');

    self::assertEquals(new BrowserReport(BrowserReportType::UnhandledRejection), $error);
  }

  #[DataProvider('invalidProvider')]
  public function testRejectsInvalidPayload(mixed $payload): void {
    $this->expectException(InvalidBrowserReportException::class);

    BrowserReport::fromPayload($payload, '');
  }

  /**
   * @return iterable<string, array{mixed}>
   */
  public static function invalidProvider(): iterable {
    yield 'not an object' => ['error'];
    yield 'no type' => [['message' => 'x']];
    yield 'type is not a string' => [['type' => ['error']]];
    yield 'unknown type' => [['type' => 'other']];
    yield 'context not an object' => [['type' => 'error', 'context' => 'x']];
    yield 'context field of a wrong type' => [['type' => 'error', 'context' => ['uptimeMs' => '15']]];
    yield 'line as string' => [['type' => 'error', 'line' => '10']];
    yield 'message as array' => [['type' => 'error', 'message' => ['x']]];
  }

}
