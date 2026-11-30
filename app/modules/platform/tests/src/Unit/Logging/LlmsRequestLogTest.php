<?php

declare(strict_types=1);

namespace Drupal\Tests\app_platform\Unit\Logging;

use Drupal\app_platform\Logging\LlmsRequestLog;
use Drupal\Tests\app_contract\Fixture\RecordingLogger;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use Psr\Log\LogLevel;
use Symfony\Component\HttpFoundation\Request;

#[CoversClass(LlmsRequestLog::class)]
final class LlmsRequestLogTest extends UnitTestCase {

  public function testServedRequest(): void {
    $logger = new RecordingLogger();

    $log = LlmsRequestLog::start(Request::create('https://example.com/blog.md?from=test'));
    $log->withResponse(200, 'HIT')->commit($logger);

    self::assertCount(1, $logger->records);
    self::assertSame(LogLevel::INFO, $logger->records[0]['level']);

    $context = $logger->records[0]['context'];
    self::assertSame('llms_request', $context['operation']);
    self::assertSame('/blog.md', $context['path']);
    self::assertSame('from=test', $context['query']);
    self::assertSame(200, $context['status']);
    self::assertSame('HIT', $context['cache']);
    self::assertSame('success', $context['outcome']);
  }

  public function testClientErrorIsWarning(): void {
    $logger = new RecordingLogger();

    LlmsRequestLog::start(Request::create('https://example.com/missing.md'))
      ->withResponse(404, 'MISS')
      ->commit($logger);

    self::assertSame(LogLevel::WARNING, $logger->records[0]['level']);
    self::assertSame('client_error', $logger->records[0]['context']['outcome']);
  }

  public function testServerErrorIsError(): void {
    $logger = new RecordingLogger();

    LlmsRequestLog::start(Request::create('https://example.com/blog.md'))
      ->withResponse(500, 'MISS')
      ->commit($logger);

    self::assertSame(LogLevel::ERROR, $logger->records[0]['level']);
    self::assertSame('server_error', $logger->records[0]['context']['outcome']);
  }

}
