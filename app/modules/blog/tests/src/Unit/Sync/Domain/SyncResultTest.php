<?php

declare(strict_types=1);

namespace Drupal\Tests\app_blog\Unit\Sync\Domain;

use Drupal\app_blog\Sync\Domain\SyncResult;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(SyncResult::class)]
final class SyncResultTest extends UnitTestCase {

  public function testEmptyRun(): void {
    $result = new SyncResult();

    self::assertSame(0, $result->found());
    self::assertSame(0, $result->created());
    self::assertSame(0, $result->updated());
    self::assertSame(0, $result->skipped());
    self::assertSame(0, $result->failed());
    self::assertSame([], $result->removed());
    self::assertSame([], $result->removalFailures());
    self::assertNull($result->removalSkipped());
  }

  public function testArticlesAreCountedByOutcomeAndAction(): void {
    $result = new SyncResult();
    $result->addArticle('success', 'created');
    $result->addArticle('success', 'updated');
    $result->addArticle('success', 'updated');
    $result->addArticle('skipped');
    $result->addArticle('exception');

    self::assertSame(1, $result->created());
    self::assertSame(2, $result->updated());
    self::assertSame(1, $result->skipped());
    self::assertSame(1, $result->failed());
  }

  public function testSuccessWithoutActionCountsAsUpdate(): void {
    $result = new SyncResult();
    $result->addArticle('success');

    self::assertSame(1, $result->updated());
  }

  public function testRemovedArticlesAreRecorded(): void {
    $result = new SyncResult();
    $result->addRemoved(10);
    $result->addRemoved(11);

    self::assertSame([10, 11], $result->removed());
  }

  public function testRemovalFailureIsRecorded(): void {
    $result = new SyncResult();
    $result->addRemovalFailure(10, 'boom');

    self::assertSame([['nid' => 10, 'error' => 'boom']], $result->removalFailures());
  }

  public function testSkippedRemovalReasonIsRecorded(): void {
    $result = new SyncResult();
    $result->skipRemoval('partial_sync');

    self::assertSame('partial_sync', $result->removalSkipped());
  }

}
