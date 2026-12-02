<?php

declare(strict_types=1);

namespace Drupal\Tests\app_blog\Unit\Logging;

use Drupal\app_blog\Logging\SyncRunLog;
use Drupal\app_blog\Sync\Domain\SyncResult;
use Drupal\Tests\app_contract\Fixture\RecordingLogger;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use Psr\Log\LogLevel;

#[CoversClass(SyncRunLog::class)]
final class SyncRunLogTest extends UnitTestCase {

  public function testRunSummary(): void {
    $logger = new RecordingLogger();

    $result = new SyncResult();
    $result->setFound(3);
    $result->addArticle('success', 'created');
    $result->addArticle('success', 'updated');
    $result->addArticle('skipped');
    $result->addRemoved(10);
    $result->addRemoved(11);

    SyncRunLog::start('/content', force: FALSE, remove_missing: TRUE)
      ->withResult($result)
      ->withOutcome('success')
      ->commit($logger);

    self::assertCount(1, $logger->records);
    self::assertSame(LogLevel::INFO, $logger->records[0]['level']);

    $context = $logger->records[0]['context'];
    self::assertSame('blog_sync', $context['operation']);
    self::assertSame('/content', $context['working_directory']);
    self::assertFalse($context['force']);
    self::assertTrue($context['remove_missing']);
    self::assertSame(3, $context['articles_found']);
    self::assertSame(1, $context['articles_created']);
    self::assertSame(1, $context['articles_updated']);
    self::assertSame(1, $context['articles_skipped']);
    self::assertSame(0, $context['articles_failed']);
    self::assertSame(2, $context['articles_removed']);
    self::assertSame([10, 11], $context['removed_ids']);
    self::assertArrayNotHasKey('removal_failures', $context);
    self::assertArrayNotHasKey('removal_skipped', $context);
  }

  public function testFailedArticleIsCounted(): void {
    $logger = new RecordingLogger();

    $result = new SyncResult();
    $result->addArticle('exception');

    SyncRunLog::start('/content', force: FALSE, remove_missing: FALSE)
      ->withResult($result)
      ->withOutcome('success')
      ->commit($logger);

    self::assertSame(1, $logger->records[0]['context']['articles_failed']);
  }

  public function testRemovalFailureIsRecorded(): void {
    $logger = new RecordingLogger();

    $result = new SyncResult();
    $result->addRemovalFailure(10, 'boom');

    SyncRunLog::start('/content', force: FALSE, remove_missing: TRUE)
      ->withResult($result)
      ->withOutcome('success')
      ->commit($logger);

    self::assertSame([['nid' => 10, 'error' => 'boom']], $logger->records[0]['context']['removal_failures']);
    self::assertArrayNotHasKey('removed_ids', $logger->records[0]['context']);
  }

  public function testRemovalSkippedReasonIsRecorded(): void {
    $logger = new RecordingLogger();

    $result = new SyncResult();
    $result->skipRemoval('partial_sync');

    SyncRunLog::start('/content', force: FALSE, remove_missing: TRUE)
      ->withResult($result)
      ->withOutcome('success')
      ->commit($logger);

    self::assertSame('partial_sync', $logger->records[0]['context']['removal_skipped']);
  }

  public function testFailedRunIsAnError(): void {
    $logger = new RecordingLogger();

    SyncRunLog::start('/content', force: FALSE, remove_missing: FALSE)
      ->withOutcome('exception')
      ->withError(new \RuntimeException('boom'))
      ->commit($logger);

    self::assertSame(LogLevel::ERROR, $logger->records[0]['level']);
    self::assertSame('boom', $logger->records[0]['context']['error_message']);
  }

}
