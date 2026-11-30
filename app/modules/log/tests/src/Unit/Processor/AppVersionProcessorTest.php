<?php

declare(strict_types=1);

namespace Drupal\Tests\app_log\Unit\Processor;

use Drupal\app_contract\Contract\Release\GitReleaseProvider;
use Drupal\app_log\Processor\AppVersionProcessor;
use Drupal\Tests\UnitTestCase;
use Monolog\Level;
use Monolog\LogRecord;
use PHPUnit\Framework\Attributes\CoversClass;
use Prophecy\PhpUnit\ProphecyTrait;

#[CoversClass(AppVersionProcessor::class)]
final class AppVersionProcessorTest extends UnitTestCase {

  use ProphecyTrait;

  public function testAddsAppVersion(): void {
    $app_release = $this->prophesize(GitReleaseProvider::class);
    $app_release->version()->willReturn('26.10.1');

    $record = new AppVersionProcessor($app_release->reveal())(new LogRecord(new \DateTimeImmutable(), 'test', Level::Info, 'message'));

    self::assertSame('26.10.1', $record->extra['app_version']);
  }

  public function testAddsNullWithoutRelease(): void {
    $app_release = $this->prophesize(GitReleaseProvider::class);
    $app_release->version()->willReturn(NULL);

    $record = new AppVersionProcessor($app_release->reveal())(new LogRecord(new \DateTimeImmutable(), 'test', Level::Info, 'message'));

    self::assertNull($record->extra['app_version']);
  }

}
