<?php

declare(strict_types=1);

namespace Drupal\Tests\app_blog\Unit\Logging;

use Drupal\app_blog\Logging\ArticleSyncLog;
use Drupal\Tests\app_contract\Fixture\RecordingLogger;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use Psr\Log\LogLevel;

#[CoversClass(ArticleSyncLog::class)]
final class ArticleSyncLogTest extends UnitTestCase {

  public function testUpdatedArticle(): void {
    $logger = new RecordingLogger();

    ArticleSyncLog::start('blog/2024/article')
      ->withNodeId(42)
      ->withLanguages(['ru', 'en'])
      ->withAction('updated')
      ->withOutcome('success')
      ->commit($logger);

    self::assertCount(1, $logger->records);
    self::assertSame(LogLevel::INFO, $logger->records[0]['level']);

    $context = $logger->records[0]['context'];
    self::assertSame('article_sync', $context['operation']);
    self::assertSame('blog/2024/article', $context['external_id']);
    self::assertSame(42, $context['nid']);
    self::assertSame(['ru', 'en'], $context['languages']);
    self::assertSame('updated', $context['action']);
    self::assertSame('success', $context['outcome']);
  }

  public function testSkippedArticleIsNotice(): void {
    $logger = new RecordingLogger();

    ArticleSyncLog::start('blog/2024/article')
      ->withOutcome('skipped')
      ->commit($logger);

    self::assertSame(LogLevel::NOTICE, $logger->records[0]['level']);
    self::assertArrayNotHasKey('action', $logger->records[0]['context']);
  }

  public function testFailedArticleIsAnError(): void {
    $logger = new RecordingLogger();

    ArticleSyncLog::start('blog/2024/article')
      ->withOutcome('exception')
      ->withError(new \RuntimeException('boom'))
      ->commit($logger);

    self::assertSame(LogLevel::ERROR, $logger->records[0]['level']);
    self::assertSame('boom', $logger->records[0]['context']['error_message']);
  }

}
