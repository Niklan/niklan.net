<?php

declare(strict_types=1);

namespace Drupal\Tests\app_file\Unit\Logging;

use Drupal\app_file\Logging\FileSyncLog;
use Drupal\Tests\app_contract\Fixture\RecordingLogger;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use Psr\Log\LogLevel;

#[CoversClass(FileSyncLog::class)]
final class FileSyncLogTest extends UnitTestCase {

  public function testCreatedFile(): void {
    $logger = new RecordingLogger();

    FileSyncLog::start('public://2026-11/image.png')
      ->withFileId(7)
      ->withAction('created')
      ->commit($logger);

    self::assertCount(1, $logger->records);
    self::assertSame(LogLevel::INFO, $logger->records[0]['level']);

    $context = $logger->records[0]['context'];
    self::assertSame('file_sync', $context['operation']);
    self::assertSame('public://2026-11/image.png', $context['path']);
    self::assertSame('success', $context['outcome']);
    self::assertSame(7, $context['fid']);
    self::assertSame('created', $context['action']);
  }

  public function testExternalUrlIsDebug(): void {
    $logger = new RecordingLogger();

    FileSyncLog::start('https://example.com/image.png')
      ->withOutcome('unsupported_external')
      ->commit($logger);

    self::assertSame(LogLevel::DEBUG, $logger->records[0]['level']);
  }

  public function testChecksumFailureIsAnError(): void {
    $logger = new RecordingLogger();

    FileSyncLog::start('/missing/file.png')
      ->withOutcome('checksum_error')
      ->commit($logger);

    self::assertSame(LogLevel::ERROR, $logger->records[0]['level']);
  }

}
