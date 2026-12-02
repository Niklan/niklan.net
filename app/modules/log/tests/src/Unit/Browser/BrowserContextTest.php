<?php

declare(strict_types=1);

namespace Drupal\Tests\app_log\Unit\Browser;

use Drupal\app_log\Browser\BrowserContext;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(BrowserContext::class)]
final class BrowserContextTest extends UnitTestCase {

  public function testFromPayload(): void {
    $context = BrowserContext::fromPayload([
      'viewport' => '1280x720',
      'language' => 'en-US',
      'connection' => '4g',
      'online' => FALSE,
      'visibility' => 'visible',
      'loaded' => TRUE,
      'uptimeMs' => 1500,
      'webdriver' => TRUE,
      'dpr' => 2.5,
      'saveData' => TRUE,
      'colorScheme' => 'dark',
      'referrer' => 'https://example.com/',
      'query' => '?page=2',
      'sessionId' => '8b8c',
      'fingerprint' => 'ff',
      'previousRequestId' => 'page-request-1',
      'initiatorType' => 'script',
      'httpStatus' => 404,
      'metric' => 'LCP',
      'metricValue' => 4200.4,
      'breadcrumbs' => [
        ['type' => 'click', 'detail' => '//button', 'at' => 10],
        ['type' => '', 'detail' => 'ignored', 'at' => 0],
        'not an object',
      ],
      'unknown' => 'dropped',
    ]);

    self::assertSame([
      'viewport' => '1280x720',
      'language' => 'en-US',
      'connection' => '4g',
      'online' => FALSE,
      'visibility' => 'visible',
      'loaded' => TRUE,
      'uptime_ms' => 1500,
      'webdriver' => TRUE,
      'dpr' => 2.5,
      'save_data' => TRUE,
      'color_scheme' => 'dark',
      'referrer' => 'https://example.com/',
      'query' => '?page=2',
      'session_id' => '8b8c',
      'fingerprint' => 'ff',
      'previous_request_id' => 'page-request-1',
      'initiator_type' => 'script',
      'http_status' => 404,
      'metric' => 'LCP',
      'metric_value' => 4200.4,
      'breadcrumbs' => [
        ['type' => 'click', 'detail' => '//button', 'at' => 10],
      ],
    ], $context->toArray());
  }

  public function testMissingContext(): void {
    self::assertEquals(new BrowserContext(), BrowserContext::fromPayload(payload: NULL));
  }

  public function testOmitsUnknownDetails(): void {
    self::assertSame(new BrowserContext()->toArray()['viewport'], BrowserContext::fromPayload([])->toArray()['viewport']);
    self::assertArrayNotHasKey('dpr', BrowserContext::fromPayload([])->toArray());
    self::assertArrayNotHasKey('breadcrumbs', BrowserContext::fromPayload([])->toArray());
  }

  public function testDropsBrokenOptionalDetails(): void {
    $context = BrowserContext::fromPayload([
      'dpr' => 'high',
      'saveData' => 'yes',
      'httpStatus' => '404',
      'metricValue' => 'slow',
      'sessionId' => 42,
      'breadcrumbs' => 'not a list',
    ]);

    self::assertNull($context->dpr);
    self::assertNull($context->saveData);
    self::assertNull($context->httpStatus);
    self::assertNull($context->metricValue);
    self::assertSame('', $context->sessionId);
    self::assertSame([], $context->breadcrumbs);
  }

  public function testCapsDetails(): void {
    $context = BrowserContext::fromPayload([
      'sessionId' => \str_repeat('a', 100),
      'breadcrumbs' => \array_fill(0, 30, [
        'type' => 'click',
        'detail' => \str_repeat('b', 400),
        'at' => 1,
      ]),
    ]);

    self::assertSame(64, \mb_strlen($context->sessionId));
    self::assertCount(BrowserContext::MAX_BREADCRUMBS, $context->breadcrumbs);
    self::assertSame(BrowserContext::MAX_BREADCRUMB_DETAIL, \mb_strlen($context->breadcrumbs[0]['detail']));
  }

  #[DataProvider('invalidProvider')]
  public function testRejectsInvalidPayload(mixed $payload): void {
    $this->expectException(\TypeError::class);

    BrowserContext::fromPayload($payload);
  }

  /**
   * @return iterable<string, array{mixed}>
   */
  public static function invalidProvider(): iterable {
    yield 'not an object' => ['1280x720'];
    yield 'viewport as an integer' => [['viewport' => 1280]];
    yield 'online as a string' => [['online' => 'yes']];
    yield 'uptime as a string' => [['uptimeMs' => '15']];
  }

}
