<?php

declare(strict_types=1);

namespace Drupal\Tests\app_log\Unit\Processor;

use Drupal\app_log\Processor\UtcTimezoneProcessor;
use Drupal\Tests\UnitTestCase;
use Monolog\Level;
use Monolog\LogRecord;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(UtcTimezoneProcessor::class)]
final class UtcTimezoneProcessorTest extends UnitTestCase {

  public function testConvertsDatetimeToUtc(): void {
    $datetime = new \DateTimeImmutable('2026-10-22 15:00:00', new \DateTimeZone('Asia/Jerusalem'));

    $record = new UtcTimezoneProcessor()(new LogRecord($datetime, 'test', Level::Info, 'message'));

    self::assertSame('UTC', $record->datetime->getTimezone()->getName());
    self::assertSame($datetime->getTimestamp(), $record->datetime->getTimestamp());
  }

}
