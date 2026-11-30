<?php

declare(strict_types=1);

namespace Drupal\Tests\app_media\Unit\Logging;

use Drupal\app_media\Logging\MediaSyncLog;
use Drupal\Tests\app_contract\Fixture\RecordingLogger;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use Psr\Log\LogLevel;

#[CoversClass(MediaSyncLog::class)]
final class MediaSyncLogTest extends UnitTestCase {

  public function testCreatedMedia(): void {
    $logger = new RecordingLogger();

    MediaSyncLog::start('public://2026-11/image.png')
      ->withMediaId(11)
      ->withMediaType('image')
      ->withAction('created')
      ->commit($logger);

    self::assertCount(1, $logger->records);
    self::assertSame(LogLevel::INFO, $logger->records[0]['level']);

    $context = $logger->records[0]['context'];
    self::assertSame('media_sync', $context['operation']);
    self::assertSame('success', $context['outcome']);
    self::assertSame(11, $context['mid']);
    self::assertSame('image', $context['media_type']);
    self::assertSame('created', $context['action']);
  }

  public function testUnsupportedExternalIsWarning(): void {
    $logger = new RecordingLogger();

    MediaSyncLog::start('https://example.com/file.zip')
      ->withOutcome('unsupported_external')
      ->commit($logger);

    self::assertSame(LogLevel::WARNING, $logger->records[0]['level']);
  }

  public function testInvalidYoutubeUrlIsWarning(): void {
    $logger = new RecordingLogger();

    MediaSyncLog::start('https://youtube.com/watch')
      ->withOutcome('invalid_youtube_url')
      ->commit($logger);

    self::assertSame(LogLevel::WARNING, $logger->records[0]['level']);
  }

  public function testExceptionIsAnError(): void {
    $logger = new RecordingLogger();

    MediaSyncLog::start('public://2026-11/image.png')
      ->withOutcome('exception')
      ->withError(new \RuntimeException('boom'))
      ->commit($logger);

    self::assertSame(LogLevel::ERROR, $logger->records[0]['level']);
    self::assertSame('boom', $logger->records[0]['context']['error_message']);
  }

}
