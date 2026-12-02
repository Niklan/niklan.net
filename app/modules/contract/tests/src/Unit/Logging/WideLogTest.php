<?php

declare(strict_types=1);

namespace Drupal\Tests\app_contract\Unit\Logging;

use Drupal\app_contract\Logging\WideLog;
use Drupal\Tests\app_contract\Fixture\NoticeLog;
use Drupal\Tests\app_contract\Fixture\RecordingLogger;
use Drupal\Tests\app_contract\Fixture\TestLog;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use Psr\Log\LogLevel;

#[CoversClass(WideLog::class)]
final class WideLogTest extends UnitTestCase {

  public function testCommitWritesExactlyOneEntry(): void {
    $logger = new RecordingLogger();

    TestLog::start(['outcome' => 'success'])->commit($logger);

    self::assertCount(1, $logger->records);
    self::assertSame(TestLog::MESSAGE, $logger->records[0]['message']);
    self::assertSame('success', $logger->records[0]['context']['outcome']);
    self::assertSame('test', $logger->records[0]['context']['operation']);
  }

  public function testSuccessIsInformational(): void {
    $logger = new RecordingLogger();

    TestLog::start(['outcome' => 'success'])->commit($logger);

    self::assertSame(LogLevel::INFO, $logger->records[0]['level']);
  }

  public function testUnspecifiedOutcomeIsAnError(): void {
    $logger = new RecordingLogger();

    TestLog::start()->commit($logger);

    self::assertSame(LogLevel::ERROR, $logger->records[0]['level']);
  }

  public function testNonSuccessOutcomeIsAnError(): void {
    $logger = new RecordingLogger();

    TestLog::start(['outcome' => 'skipped'])->commit($logger);

    self::assertSame(LogLevel::ERROR, $logger->records[0]['level']);
  }

  public function testLevelCanBeOverridden(): void {
    $logger = new RecordingLogger();

    NoticeLog::start(['outcome' => 'skipped'])->commit($logger);

    self::assertSame(LogLevel::NOTICE, $logger->records[0]['level']);
  }

  public function testDurationIsAddedOnCommit(): void {
    $logger = new RecordingLogger();
    $log = TestLog::start(['outcome' => 'success']);

    $log->commit($logger);

    $duration = $logger->records[0]['context']['duration_ms'];
    self::assertIsInt($duration);
    self::assertGreaterThanOrEqual(0, $duration);
  }

}
